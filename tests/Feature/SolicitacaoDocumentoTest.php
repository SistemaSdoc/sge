<?php

use App\Actions\Tenant\SolicitacaoDocumento\EmitirSolicitacaoDocumento;
use App\Actions\Tenant\SolicitacaoDocumento\EncaminharCertificadosParaTutela;
use App\Http\Controllers\Tenant\SolicitacaoDocumentoController;
use App\Http\Requests\Tenant\InstituicaoCurso\StoreDisciplinaRequest;
use App\Http\Requests\Tenant\StoreSolicitacaoDocumentoRequest;
use App\Jobs\Tenant\SolicitacaoDocumento\SincronizarEstadoCertificado;
use App\Jobs\Tenant\SolicitacaoDocumento\SincronizarEstadoCertificadoNaTutela;
use App\Models\Central\AnoLectivo;
use App\Models\Central\Curso;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\Candidato;
use App\Models\Tenant\Classe;
use App\Models\Tenant\ClasseTurnoDisciplina;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Disciplina;
use App\Models\Tenant\ElementoGrupoPap;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Inscricao;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\NivelEnsino;
use App\Models\Tenant\Nota;
use App\Models\Tenant\Professor;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Services\Tenant\CertificadosEmissaoService;
use App\Services\Tenant\CertificadoService;
use App\Services\Tenant\Dashboards\DashboardDirectorService;
use App\Services\Tenant\ElegibilidadeDocumentoService;
use App\Services\Tenant\SolicitacaoDocumento\EnviarCertificadoParaTutela;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(fn () => prepareSolicitacaoDocumentoTestTenant($this));

afterEach(fn () => cleanupSolicitacaoDocumentoTestTenant($this));

it('uses the central connection for academic catalog validation', function () {
    $centralConnection = config('tenancy.database.central_connection');
    $solicitacaoRules = (new StoreSolicitacaoDocumentoRequest)->rules();
    $disciplinaRules = (new StoreDisciplinaRequest)->rules();

    expect((new AnoLectivo)->getConnectionName())->toBe($centralConnection)
        ->and((new Disciplina)->getConnectionName())->toBe($centralConnection)
        ->and((string) $solicitacaoRules['ano_lectivo_id'][2])->toBe('exists:'.$centralConnection.'.ano_lectivos,id')
        ->and((string) $disciplinaRules['disciplina_id'][1])->toBe('exists:'.$centralConnection.'.disciplinas,id');
});

it('aluno can access the document request page', function () {
    $role = Role::findOrCreate('Aluno', 'tenant');
    $user = User::factory()->create();
    $user->assignRole($role);
    createCompleteSolicitacaoDocumentoTestAluno($user);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos');

    $response->assertOk();
    $response->assertInertia(
        fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/aluno/index')
    );
});

it('director can access the college document requests page', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio do Diretor',
        'sigla' => 'CD',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $user = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/colegio');

    $response->assertOk();
    $response->assertInertia(
        fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/colegio/index')
    );

    $this->get('/dashboard/solicitacoes-documentos/colegio?modo=novo-pedido-tutela')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/colegio/novo-pedido')
            ->has('alunos_elegiveis_tutela')
            ->where('url_lista_pedidos', route('tenant.dashboard.solicitacoes-documentos.colegio.index'))
        );
});

it('redirects an institute from the college requests route to document emission', function () {
    $instituto = Instituicao::create([
        'nome' => 'Instituto de Tutela',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create([
        'instituicao_id' => $instituto->id,
    ]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($user)
        ->get('/dashboard/solicitacoes-documentos/colegio')
        ->assertRedirect(route('tenant.dashboard.solicitacoes-documentos.emissao.index'));
});

it('calculates the responsible institution for the remaining workflow', function () {
    $instituto = Instituicao::create([
        'nome' => 'Instituto Teste',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $colegio = Instituicao::create([
        'nome' => 'Colégio Teste',
        'sigla' => 'CT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $pedidoLocal = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituto->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Necessário para matrícula',
        'status' => 'pendente',
    ]);

    $pedidoColégio = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Necessário para matrícula',
        'status' => 'pendente',
    ]);

    $pedidoCertificado = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Necessário para matrícula',
        'status' => 'pendente',
    ]);

    expect($pedidoLocal->instituicaoResponsavelId())->toBe($instituto->id)
        ->and($pedidoColégio->instituicaoResponsavelId())->toBe($colegio->id)
        ->and($pedidoCertificado->instituicaoResponsavelId())->toBe($instituto->id);
});

it('includes pending document requests in dashboard actions', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituição Teste',
        'sigla' => 'IT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Necessário para matrícula',
        'status' => 'pendente',
    ]);

    SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Necessário para matrícula',
        'status' => 'pendente',
    ]);

    SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Necessário para matrícula',
        'status' => 'entregue',
    ]);

    $acoes = (new DashboardDirectorService)->obterAccoesPendentes($instituicao->id);

    expect(collect($acoes)->firstWhere('id', 'pending-solicitacoes-documentos')['count'])->toBe(2)
        ->and(collect($acoes)->firstWhere('id', 'pending-solicitacoes-documentos')['title'])->toBe('Solicitações de Documentos Pendentes');
});

it('lets college staff request an eligible certificate directly from the tutor', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Pedido Directo',
        'sigla' => 'CPD',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto Tutor Directo',
        'sigla' => 'ITD',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $user = User::factory()->create(['instituicao_id' => $colegio->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));
    $aluno = createCompleteSolicitacaoDocumentoTestAluno($user);
    $cursoTutelado = $aluno->inscricao->cursoClasseTurno->cursoClasse->cursoTutelado;
    $cursoTutelado->update([
        'tipo_tutela' => 'externa',
        'instituicao_tutora_id' => $instituto->id,
    ]);
    $turma = Turma::create([
        'curso_classe_turno_id' => $aluno->inscricao->cursoClasseTurno->id,
        'nome' => 'Turma Final',
        'sala' => 'Sala Final',
        'ano_lectivo_id' => $aluno->inscricao->ano_lectivo_id,
    ]);
    $matricula = TurmaAluno::create([
        'turma_id' => $turma->id,
        'aluno_id' => $aluno->id,
        'activo' => true,
        'ano_lectivo_id' => $aluno->inscricao->ano_lectivo_id,
    ]);
    $candidatoSegundo = Candidato::create([
        'nome' => 'Segundo Aluno Elegível',
        'bi' => 'BI-'.Str::uuid(),
        'genero' => 'M',
        'nacionalidade' => 'Angolana',
        'naturalidade' => 'Luanda',
        'filiacao' => 'Filiação de teste',
        'data_nascimento' => '2000-01-01',
        'numero_estudante' => 'EST-'.Str::uuid(),
        'telefone' => '900000001',
        'email' => 'segundo-'.Str::uuid().'@example.com',
        'municipio' => 'Luanda',
        'morada' => 'Morada de teste',
    ]);
    $inscricaoSegundo = Inscricao::create([
        'curso_classe_turno_id' => $aluno->inscricao->curso_classe_turno_id,
        'candidato_id' => $candidatoSegundo->id,
        'ano_lectivo_id' => $aluno->inscricao->ano_lectivo_id,
        'status' => 'aprovado',
    ]);
    $userSegundo = User::factory()->create(['instituicao_id' => $colegio->id]);
    $alunoSegundo = Aluno::create([
        'user_id' => $userSegundo->id,
        'inscricao_id' => $inscricaoSegundo->id,
        'instituicao_id' => $colegio->id,
        'situacao' => 'activo',
    ]);
    $matriculaSegundo = TurmaAluno::create([
        'turma_id' => $turma->id,
        'aluno_id' => $alunoSegundo->id,
        'activo' => true,
        'ano_lectivo_id' => $alunoSegundo->inscricao->ano_lectivo_id,
    ]);

    $elegibilidade = Mockery::mock(ElegibilidadeDocumentoService::class);
    $elegibilidade->shouldReceive('contextoCertificado')
        ->times(3)
        ->with(Mockery::on(fn (Aluno $candidato): bool => in_array($candidato->id, [$aluno->id, $alunoSegundo->id], true)))
        ->andReturn([
            'tenant_tutor_id' => (string) Str::uuid(),
            'curso_tutelado_shared_id' => (string) Str::uuid(),
            'instituicao_tutora_id' => $instituto->id,
            'tutela_externa' => true,
        ]);
    app()->instance(ElegibilidadeDocumentoService::class, $elegibilidade);

    $certificado = Mockery::mock(CertificadoService::class);
    $certificado->shouldReceive('motivoBloqueioEmissao')
        ->times(3)
        ->with(
            Mockery::on(fn (Aluno $candidato): bool => in_array($candidato->id, [$aluno->id, $alunoSegundo->id], true)),
            Mockery::on(fn (Turma $turmaCandidata): bool => $turmaCandidata->is($turma)),
        )
        ->andReturn(null);
    app()->instance(CertificadoService::class, $certificado);

    $encaminhamento = Mockery::mock(EnviarCertificadoParaTutela::class);
    $encaminhamento->shouldReceive('handle')
        ->times(3)
        ->withArgs(fn (...$argumentos): bool => isset($argumentos[0])
            && $argumentos[0] instanceof SolicitacaoDocumento
            && in_array($argumentos[0]->aluno_id, [$aluno->id, $alunoSegundo->id], true))
        ->andReturn(true);
    app()->instance(EnviarCertificadoParaTutela::class, $encaminhamento);

    $this->actingAs($user, 'tenant')
        ->post('/dashboard/solicitacoes-documentos/colegio/solicitar-tutela', [
            'turma_aluno_ids' => [$matricula->id, $matriculaSegundo->id],
            'motivo' => 'Solicitação administrativa do colégio',
        ])
        ->assertRedirect('/dashboard/solicitacoes-documentos/colegio')
        ->assertSessionHas('success', '2 solicitações enviadas directamente à tutela. O instituto já pode acompanhá-las.');

    expect(SolicitacaoDocumento::query()->whereIn('aluno_id', [$aluno->id, $alunoSegundo->id])->count())->toBe(2);

    $this->assertDatabaseHas('solicitacoes_documentos', [
        'aluno_id' => $aluno->id,
        'tipo_documento' => 'certificado',
        'status' => SolicitacaoDocumento::STATUS_PENDENTE,
        'estado_pagamento' => 'pendente',
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
    ]);

    $pedidoExistente = SolicitacaoDocumento::query()
        ->where('aluno_id', $aluno->id)
        ->where('tipo_documento', 'certificado')
        ->firstOrFail();
    $pedidoExistente->forceFill([
        'origem_solicitacao' => 'aluno',
        'pagamento_dispensado' => false,
    ])->save();

    $this->post('/dashboard/solicitacoes-documentos/colegio/solicitar-tutela', [
        'turma_aluno_ids' => [$matricula->id],
        'motivo' => 'Encaminhar o pedido já existente',
    ])->assertRedirect('/dashboard/solicitacoes-documentos/colegio')
        ->assertSessionHas('success', 'Solicitação enviada directamente à tutela. O instituto já pode acompanhá-la.');

    expect(SolicitacaoDocumento::query()
        ->where('aluno_id', $aluno->id)
        ->where('tipo_documento', 'certificado')
        ->count())->toBe(1)
        ->and($pedidoExistente->fresh()->origem_solicitacao)->toBe('aluno');
});

it('emits an approved document and stores a generated pdf', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Teste',
        'sigla' => 'CT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $tutora = Instituicao::create([
        'nome' => 'Instituto Tutora',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $instituicao = Instituicao::create([
        'nome' => 'Instituição Emissora',
        'sigla' => 'IE',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $tutora->id,
        'instituicao_aprovadora_id' => $tutora->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Necessário para matrícula',
        'observacoes' => 'Pedido de teste',
        'status' => 'aprovado',
        'numero_processo' => '00001/2026',
        'data_solicitacao' => now(),
    ]);

    $response = $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/emitir', [
        'numero_registro_tutora' => 'REG/2026/0001',
    ]);

    $response->assertRedirect();

    expect($solicitacao->fresh()->status)->toBe('aprovado')
        ->and($solicitacao->fresh()->numero_registro_tutora)->toBe('REG/2026/0001')
        ->and($solicitacao->fresh()->data_emissao)->not->toBeNull();
});

it('does not emit documents approved only by the origin institution', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Teste',
        'sigla' => 'CT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $tutora = Instituicao::create([
        'nome' => 'Instituto Tutora',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $tutora->id,
        'instituicao_aprovadora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Necessário para matrícula',
        'observacoes' => 'Pedido de teste',
        'status' => 'aprovado',
        'numero_processo' => '00001/2026',
        'data_solicitacao' => now(),
    ]);

    $user = User::factory()->create([
        'nome' => 'Emissor Teste',
        'email' => 'emissor-teste@example.com',
        'instituicao_id' => $colegio->id,
    ]);
    $user->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    $this->actingAs($user);

    $response = $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/emitir', [
        'numero_registro_tutora' => 'REG/2026/0001',
    ]);

    $response->assertStatus(422);

    expect($solicitacao->fresh()->status)->toBe('aprovado')
        ->and($solicitacao->fresh()->data_emissao)->toBeNull();
});

it('does not allow a college director to emit a tutored certificate', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $instituto = Instituicao::create([
        'nome' => 'Instituto Tutor',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_aprovadora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Conclusão do curso',
        'status' => 'pago',
        'estado_pagamento' => 'pago',
    ]);

    $director = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));
    $this->actingAs($director);

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/emitir', [
        'numero_registro_tutora' => 'REG/2026/0001',
    ])->assertForbidden();

    expect($solicitacao->fresh()->status)->toBe('pago')
        ->and($solicitacao->fresh()->data_emissao)->toBeNull();
});

it('allows a college without tutelage to issue a declaration without grades', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio sem Tutela',
        'sigla' => 'CST',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_aprovadora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Comprovativo de matrícula',
        'status' => 'aprovado',
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pago',
        'data_pagamento_confirmado' => now(),
    ]);

    $director = User::factory()->create(['instituicao_id' => $colegio->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));
    $this->actingAs($director, 'tenant');

    $emissor = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $emissor->shouldReceive('handle')->once()->with($solicitacao);

    $response = app(SolicitacaoDocumentoController::class)->emitir($solicitacao, $emissor);

    expect($response->getStatusCode())->toBe(302);
});

it('emits multiple selected requests through the same per-request emission flow', function () {
    $instituto = Instituicao::create([
        'nome' => 'Instituto Emissão em Lote',
        'sigla' => 'IEL',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $pedidos = collect(['Primeiro documento', 'Segundo documento'])
        ->map(fn (string $motivo): SolicitacaoDocumento => SolicitacaoDocumento::create([
            'instituicao_origem_id' => $instituto->id,
            'instituicao_tutora_id' => $instituto->id,
            'instituicao_aprovadora_id' => $instituto->id,
            'instituicao_emissora_id' => $instituto->id,
            'tipo_documento' => 'declaracao_sem_notas',
            'motivo' => $motivo,
            'status' => 'aprovado',
            'data_aprovacao' => now(),
            'estado_pagamento' => 'pago',
            'data_pagamento_confirmado' => now(),
        ]));

    $director = User::factory()->create(['instituicao_id' => $instituto->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));
    $this->actingAs($director, 'tenant');

    $emissor = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $emissor->shouldReceive('handle')
        ->twice()
        ->withArgs(fn (SolicitacaoDocumento $pedidoEmitido): bool => $pedidos
            ->contains(fn (SolicitacaoDocumento $pedido): bool => $pedido->is($pedidoEmitido)));
    $this->app->instance(EmitirSolicitacaoDocumento::class, $emissor);

    $this->post('/dashboard/solicitacoes-documentos/emitir-selecionados', [
        'ids' => $pedidos->pluck('id')->all(),
    ])->assertRedirect()->assertSessionHas('success', '2 documento(s) emitido(s) com sucesso.');
});

it('routes document requests to the course tutora institution', function () {
    $role = Role::findOrCreate('Aluno', 'tenant');

    $originInstitution = Instituicao::create([
        'nome' => 'Colégio Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $tutoraInstitution = Instituicao::create([
        'nome' => 'Instituto Tutora',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $course = Curso::create([
        'nome' => 'Curso de Teste',
        'duracao_anos' => 4,
        'descricao' => 'Curso de teste para solicitação de documentos',
        'status' => 1,
    ]);

    $institutionCourse = InstituicaoCurso::create([
        'curso_id' => $course->id,
        'instituicao_id' => $originInstitution->id,
        'duracao_anos' => 4,
    ]);

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $institutionCourse->id,
        'instituicao_tutora_id' => $tutoraInstitution->id,
    ]);

    $nivelEnsino = NivelEnsino::create([
        'nome' => 'Ensino Médio',
        'ordem' => 1,
        'activo' => true,
    ]);

    $classe = Classe::create([
        'nome' => '10ª Classe',
        'nivel_ensino' => 'Ensino Médio',
        'ordem' => 1,
    ]);

    $turno = Turno::create([
        'nome' => 'Manhã',
    ]);

    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
        'nivel_ensino_id' => $nivelEnsino->id,
    ]);

    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);

    $anoLectivo = createSolicitacaoDocumentoTestAnoLectivo([
        'activo' => false,
        'estado' => 'encerrado',
    ]);

    $candidato = Candidato::create([
        'nome' => 'Aluno Teste',
        'bi' => '123456789AA000',
        'numero_estudante' => 'EST-'.Str::uuid(),
        'telefone' => '999000111',
        'email' => 'aluno-teste@example.com',
        'genero' => 'M',
        'nacionalidade' => 'Angolana',
        'naturalidade' => 'Luanda',
        'filiacao' => 'Filiação de teste',
        'data_nascimento' => '2000-01-01',
        'municipio' => 'Luanda',
        'morada' => 'Morada de teste',
    ]);

    $inscricao = Inscricao::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'candidato_id' => $candidato->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'status' => 'aprovado',
    ]);

    $user = User::factory()->create([
        'nome' => 'Aluno Teste',
        'email' => 'user-aluno-teste@example.com',
        'instituicao_id' => $originInstitution->id,
    ]);
    $user->assignRole($role);

    Aluno::create([
        'user_id' => $user->id,
        'inscricao_id' => $inscricao->id,
        'situacao' => 'activo',
    ]);

    $this->actingAs($user);

    $request = StoreSolicitacaoDocumentoRequest::create('/dashboard/solicitacoes-documentos', 'POST', [
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Necessário para matrícula',
        'observacoes' => 'Pedido automático de teste',
    ]);
    $request->setContainer(app());
    $request->setRedirector(app('redirect'));
    $request->setUserResolver(fn (?string $guard = null) => $guard === 'tenant' ? $user : null);
    $request->validateResolved();

    $response = app(SolicitacaoDocumentoController::class)->store($request);
    expect($response->getStatusCode())->toBe(302);

    $this->assertDatabaseHas('solicitacoes_documentos', [
        'aluno_id' => $user->aluno->id,
        'curso_tutelado_id' => $cursoTutelado->id,
        'instituicao_origem_id' => $originInstitution->id,
        'instituicao_tutora_id' => $tutoraInstitution->id,
        'instituicao_aprovadora_id' => $tutoraInstitution->id,
        'instituicao_emissora_id' => $originInstitution->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'status' => 'pendente',
    ]);

    $pageRequest = Request::create('/dashboard/solicitacoes-documentos');
    $pageRequest->headers->set('X-Inertia', 'true');
    $pageResponse = app(SolicitacaoDocumentoController::class)
        ->index($pageRequest)
        ->toResponse($pageRequest);
    $page = json_decode($pageResponse->getContent(), true);

    expect($page['props']['solicitacoes'][0]['curso_nome'])->toBe($course->nome);
});

it('colegio can encaminhar a document request to tutela', function () {
    $role = Role::findOrCreate('Secretaria', 'tenant');

    $colegio = Instituicao::create([
        'nome' => 'Colégio Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $tutora = Instituicao::create([
        'nome' => 'Instituto Tutora',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $tutora->id,
        'instituicao_aprovadora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'historico',
        'motivo' => 'Pedido do colégio',
        'status' => 'pendente',
        'numero_processo' => '00002/2026',
        'data_solicitacao' => now(),
    ]);

    $user = User::factory()->create([
        'nome' => 'Secretaria CO',
        'email' => 'secretaria-colegio@example.com',
        'instituicao_id' => $colegio->id,
    ]);
    $user->assignRole($role);

    $this->actingAs($user);

    $response = $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/enviar-para-tutela');

    $response->assertRedirect();

    expect($solicitacao->fresh()->status)->toBe('pendente')
        ->and($solicitacao->fresh()->instituicao_aprovadora_id)->toBe($colegio->id)
        ->and($solicitacao->fresh()->data_encaminhamento)->not->toBeNull();
});

it('separates local and tutored requests on tutela page', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Teste',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $colegio = Instituicao::create([
        'nome' => 'Colégio Teste',
        'sigla' => 'CT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $curso = Curso::create([
        'nome' => 'Curso local do instituto',
        'duracao_anos' => 4,
        'descricao' => 'Curso para a listagem de pedidos da tutela',
        'status' => 1,
    ]);
    $cursoTuteladoShared = CursoTuteladoShared::create([
        'tenant_tutor_id' => 'instituto-teste',
        'tenant_tutelado_id' => 'colegio-teste',
        'curso_tutelado_tutelado_id' => (string) Str::uuid(),
        'curso_nome' => 'Curso tutelado central',
        'duracao_anos' => 4,
        'status' => 'activo',
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'curso_id' => $curso->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_aprovadora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Pedido local',
        'status' => 'pendente',
        'numero_processo' => '00003/2026',
        'data_solicitacao' => now(),
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'curso_id' => $curso->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_aprovadora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido local aprovado',
        'status' => 'aprovado',
        'estado_pagamento' => 'pendente',
        'data_aprovacao' => now(),
        'numero_processo' => '00006/2026',
        'data_solicitacao' => now(),
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'curso_tutelado_shared_id' => $cursoTuteladoShared->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_aprovadora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido tutelado',
        'status' => 'pendente',
        'estado_tutela' => 'solicitado',
        'data_aprovacao' => now(),
        'data_encaminhamento' => now(),
        'created_at' => now()->subMinutes(5),
        'numero_processo' => '00004/2026',
        'data_solicitacao' => now(),
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido ainda não encaminhado',
        'status' => 'pendente',
        'created_at' => now()->subMinutes(6),
        'numero_processo' => '00005/2026',
        'data_solicitacao' => now(),
    ]);

    $user = User::factory()->create([
        'nome' => 'Secretaria IT',
        'email' => 'secretaria-it@example.com',
        'instituicao_id' => $instituicao->id,
    ]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/tutela');

    $response->assertOk();
    $response->assertInertia(
        fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/tutela/index')
            ->has('solicitacoes_tuteladas', 1)
            ->where('solicitacoes_tuteladas.0.curso_nome', 'Curso tutelado central')
            ->where('solicitacoes_tuteladas.0.pedido_tutelado', true)
            ->where('solicitacoes_tuteladas.0.estado_tutela', 'solicitado')
            ->where('navegacao_documentos.0.key', 'emissao')
            ->where('navegacao_documentos.0.label', 'Pedidos para emitir')
            ->where('navegacao_documentos.0.active', false)
    );

    $this->get('/dashboard/solicitacoes-documentos/emissao')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/emissao/index')
            ->has('solicitacoes', 4)
        );
});

it('shows active tutela requests and excludes requests already received by the college', function () {
    $instituto = Instituicao::create([
        'nome' => 'Instituto Pedidos Activos',
        'sigla' => 'IPA',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $colegio = Instituicao::create([
        'nome' => 'Colégio Pedidos Activos',
        'sigla' => 'CPA',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    foreach ([
        'solicitado',
        'emitido',
        'devolvido',
        'recebido_colegio',
        'disponivel',
        'entregue',
    ] as $indice => $estadoTutela) {
        SolicitacaoDocumento::create([
            'instituicao_origem_id' => $colegio->id,
            'instituicao_tutora_id' => $instituto->id,
            'instituicao_emissora_id' => $instituto->id,
            'tenant_tutor_id' => (string) $this->tenant->getKey(),
            'tenant_origem_id' => (string) Str::uuid(),
            'solicitacao_origem_id' => (string) Str::uuid(),
            'tipo_documento' => 'certificado',
            'motivo' => 'Pedido de teste '.$estadoTutela,
            'status' => 'pago',
            'estado_tutela' => $estadoTutela,
            'data_encaminhamento' => now(),
            'created_at' => now()->subSeconds($indice),
        ]);
    }

    $director = User::factory()->create(['instituicao_id' => $instituto->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/solicitacoes-documentos/tutela')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/tutela/index')
            ->has('solicitacoes_tuteladas', 3)
            ->where('solicitacoes_tuteladas.0.estado_tutela', 'solicitado')
            ->where('solicitacoes_tuteladas.1.estado_tutela', 'emitido')
            ->where('solicitacoes_tuteladas.2.estado_tutela', 'devolvido')
        );
});

it('offers a certificate only after every final-class subject has a final grade', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Certificado',
        'sigla' => 'CC',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $curso = Curso::create([
        'nome' => 'Curso Certificado',
        'duracao_anos' => 1,
        'descricao' => 'Curso para validar pedido de certificado',
        'status' => 1,
    ]);

    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $colegio->id,
        'duracao_anos' => 1,
    ]);

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $colegio->id,
        'tipo_tutela' => 'propria',
    ]);

    $nivelEnsino = NivelEnsino::create([
        'nome' => 'Ensino Médio',
        'ordem' => 1,
        'activo' => true,
    ]);

    $classe = Classe::create([
        'nome' => '13ª Classe',
        'nivel_ensino' => 'Ensino Médio',
        'ordem' => 13,
        'emite_certificado' => true,
    ]);

    $turno = Turno::create(['nome' => 'Manhã']);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
        'nivel_ensino_id' => $nivelEnsino->id,
    ]);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);
    $classeAnterior = Classe::create([
        'nome' => '12ª Classe',
        'nivel_ensino' => 'Ensino Médio',
        'ordem' => 12,
    ]);
    $cursoClasseAnterior = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classeAnterior->id,
        'nivel_ensino_id' => $nivelEnsino->id,
    ]);
    $cursoClasseTurnoAnterior = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasseAnterior->id,
        'turno_id' => $turno->id,
    ]);
    $anoLectivo = createSolicitacaoDocumentoTestAnoLectivo([
        'activo' => false,
        'estado' => 'encerrado',
    ]);
    $candidato = Candidato::create([
        'nome' => 'Aluno Finalista',
        'bi' => '123456789AA001',
        'numero_estudante' => 'EST-'.Str::uuid(),
        'telefone' => '999000112',
        'email' => 'finalista@example.com',
        'genero' => 'M',
        'nacionalidade' => 'Angolana',
        'naturalidade' => 'Luanda',
        'filiacao' => 'Filiação de teste',
        'data_nascimento' => '2000-01-01',
        'municipio' => 'Luanda',
        'morada' => 'Morada de teste',
    ]);
    $inscricao = Inscricao::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'candidato_id' => $candidato->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'status' => 'aprovado',
    ]);
    $user = User::factory()->create([
        'nome' => 'Aluno Finalista',
        'email' => 'user-finalista@example.com',
        'instituicao_id' => $colegio->id,
    ]);
    $user->assignRole(Role::findOrCreate('Aluno', 'tenant'));
    $aluno = Aluno::create([
        'user_id' => $user->id,
        'inscricao_id' => $inscricao->id,
        'instituicao_id' => $colegio->id,
        'situacao' => 'activo',
    ]);

    $turma = Turma::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'nome' => 'Turma Finalista',
        'sala' => 'Sala 13',
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $turmaAnterior = Turma::create([
        'curso_classe_turno_id' => $cursoClasseTurnoAnterior->id,
        'nome' => 'Turma 12ª',
        'sala' => 'Sala 12',
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $turmaAluno = TurmaAluno::create([
        'turma_id' => $turma->id,
        'aluno_id' => $aluno->id,
        'activo' => true,
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $turmaAlunoAnterior = TurmaAluno::create([
        'turma_id' => $turmaAnterior->id,
        'aluno_id' => $aluno->id,
        'activo' => true,
        'situacao' => 'concluido',
        'ano_lectivo_id' => $anoLectivo->id,
    ]);

    $professorUser = User::factory()->create(['instituicao_id' => $colegio->id]);
    $professor = Professor::create([
        'user_id' => $professorUser->id,
        'especialidade' => 'Geral',
    ]);
    $disciplinas = collect(['Português', 'Matemática'])->map(function (string $nome) use (
        $cursoClasseTurno,
        $anoLectivo,
        $turma,
        $professor,
    ): TurmaDisciplinaProfessor {
        $disciplina = Disciplina::create([
            'nome' => $nome.' '.Str::uuid(),
            'sigla' => Str::upper(Str::random(6)),
            'carga_horaria' => 1,
        ]);
        $classeTurnoDisciplina = ClasseTurnoDisciplina::create([
            'curso_classe_turno_id' => $cursoClasseTurno->id,
            'disciplina_id' => $disciplina->id,
            'ano_lectivo_id' => $anoLectivo->id,
            'carga_horaria' => 1,
            'tem_professor' => true,
        ]);

        return TurmaDisciplinaProfessor::create([
            'classe_turno_disciplina_id' => $classeTurnoDisciplina->id,
            'turma_id' => $turma->id,
            'professor_id' => $professor->id,
        ]);
    });
    TurmaDisciplinaProfessor::create([
        'classe_turno_disciplina_id' => $disciplinas[0]->classe_turno_disciplina_id,
        'turma_id' => $turma->id,
        'professor_id' => $professor->id,
    ]);
    $disciplinaAnterior = Disciplina::create([
        'nome' => 'História '.Str::uuid(),
        'sigla' => Str::upper(Str::random(6)),
        'carga_horaria' => 1,
    ]);
    $classeTurnoDisciplinaAnterior = ClasseTurnoDisciplina::create([
        'curso_classe_turno_id' => $cursoClasseTurnoAnterior->id,
        'disciplina_id' => $disciplinaAnterior->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'carga_horaria' => 1,
        'tem_professor' => true,
    ]);
    $turmaDisciplinaProfessorAnterior = TurmaDisciplinaProfessor::create([
        'classe_turno_disciplina_id' => $classeTurnoDisciplinaAnterior->id,
        'turma_id' => $turmaAnterior->id,
        'professor_id' => $professor->id,
    ]);
    Nota::create([
        'turma_aluno_id' => $turmaAluno->id,
        'turma_disciplina_professor_id' => $disciplinas[0]->id,
        'periodo' => 3,
        'media_final' => 14,
    ]);

    $certificadoService = app(CertificadoService::class);
    $emissaoService = app(CertificadosEmissaoService::class);
    $cursosCertificaveis = collect([[
        'id' => (string) $cursoTutelado->getKey(),
        'curso_classe_id' => (string) $cursoClasse->getKey(),
    ]]);
    $certificadosPorEmitir = fn () => $emissaoService
        ->matriculasElegiveis($colegio->id, $cursosCertificaveis)
        ->count();

    expect($certificadosPorEmitir())->toBe(0);
    expect(fn () => $certificadoService->validarEmissao($aluno, $turma))
        ->toThrow(ValidationException::class);

    $this->actingAs($user);

    $this->get('/dashboard/solicitacoes-documentos')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/aluno/index')
            ->where('pode_certificado', false)
            ->has('tipos', 3)
        );

    $this->post('/dashboard/solicitacoes-documentos', [
        'tipo_documento' => 'certificado',
        'motivo' => 'Comprovar a conclusão do curso',
        'instituicao_emissora_id' => $colegio->id,
    ])->assertRedirect('/dashboard/solicitacoes-documentos')
        ->assertSessionHasErrors('tipo_documento');

    $this->assertDatabaseMissing('solicitacoes_documentos', [
        'aluno_id' => $aluno->id,
        'tipo_documento' => 'certificado',
    ]);

    expect(app(CertificadoService::class)
        ->motivoBloqueioEmissao($aluno, $turma))->not->toBeNull();

    Nota::create([
        'turma_aluno_id' => $turmaAluno->id,
        'turma_disciplina_professor_id' => $disciplinas[1]->id,
        'periodo' => 3,
        'media_final' => 15,
    ]);

    expect(app(CertificadoService::class)
        ->motivoBloqueioEmissao($aluno, $turma))->not->toBeNull();

    Nota::create([
        'turma_aluno_id' => $turmaAlunoAnterior->id,
        'turma_disciplina_professor_id' => $turmaDisciplinaProfessorAnterior->id,
        'periodo' => 3,
        'media_final' => 13,
    ]);

    expect($certificadosPorEmitir())->toBe(0);

    $grupoPap = GrupoPap::create([
        'turma_id' => $turma->id,
        'nome_grupo' => 'PAP do aluno finalista',
        'nota_final' => null,
    ]);
    $elementoPap = ElementoGrupoPap::create([
        'grupo_pap_id' => $grupoPap->id,
        'aluno_id' => $aluno->id,
        'nota_individual' => null,
    ]);

    expect(app(CertificadoService::class)
        ->motivoBloqueioEmissao($aluno, $turma))->toBe('A nota final da PAP deve estar lançada antes de emitir o certificado.');
    expect(fn () => $certificadoService->validarEmissao($aluno, $turma))
        ->toThrow(ValidationException::class);

    $elementoPap->update(['nota_individual' => 16]);

    expect($certificadoService->motivoBloqueioEmissao($aluno, $turma))->toBeNull()
        ->and($certificadosPorEmitir())->toBe(1);

    $institutoTutor = Instituicao::create([
        'nome' => 'Instituto Tutor do Modal',
        'sigla' => 'ITM',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $tutelaShared = CursoTuteladoShared::create([
        'tenant_tutor_id' => (string) $this->tenant->getKey(),
        'tenant_tutelado_id' => (string) $this->tenant->getKey(),
        'curso_tutelado_tutelado_id' => (string) $cursoTutelado->getKey(),
        'curso_id' => (string) $curso->getKey(),
        'curso_nome' => $curso->nome,
        'duracao_anos' => 1,
        'status' => 'activo',
    ]);
    $cursoTutelado->update([
        'tipo_tutela' => 'externa',
        'instituicao_tutora_id' => $institutoTutor->id,
        'curso_tutelado_shared_id' => $tutelaShared->getKey(),
    ]);
    SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'curso_id' => $curso->id,
        'curso_tutelado_id' => $cursoTutelado->id,
        'turma_id' => $turma->id,
        'classe_id' => $classe->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $institutoTutor->id,
        'tipo_documento' => 'certificado',
        'origem_solicitacao' => 'aluno',
        'motivo' => 'Pedido pendente do aluno',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
    ]);
    $director = User::factory()->create(['instituicao_id' => $colegio->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/solicitacoes-documentos/colegio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('alunos_elegiveis_tutela', 1)
            ->where('alunos_elegiveis_tutela.0.aluno_id', $aluno->id)
            ->where('alunos_elegiveis_tutela.0.nome', 'Aluno Finalista')
            ->where('alunos_elegiveis_tutela.0.pedido_existente', true)
        );

    $cursoTutelado->update([
        'tipo_tutela' => 'propria',
        'instituicao_tutora_id' => $colegio->id,
        'curso_tutelado_shared_id' => null,
    ]);

    $this->get('/dashboard/solicitacoes-documentos')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('pode_certificado', true)
            ->has('tipos', 4));

    $this->post('/dashboard/solicitacoes-documentos', [
        'tipo_documento' => 'certificado',
        'motivo' => 'Comprovar a conclusão do curso',
        'instituicao_emissora_id' => $colegio->id,
    ])->assertRedirect('/dashboard/solicitacoes-documentos');

    $this->assertDatabaseHas('solicitacoes_documentos', [
        'aluno_id' => $aluno->id,
        'tipo_documento' => 'certificado',
    ]);
});

it('allows a graded declaration request when the college emits through its own tutelage', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Tutela Própria',
        'sigla' => 'CTP',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $curso = Curso::create([
        'nome' => 'Curso Tutela Própria',
        'duracao_anos' => 3,
        'descricao' => 'Curso próprio do colégio',
        'status' => 1,
    ]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $colegio->id,
        'duracao_anos' => 3,
    ]);
    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $colegio->id,
        'tipo_tutela' => 'propria',
    ]);

    $nivel = NivelEnsino::create([
        'nome' => 'Ensino Médio Próprio',
        'ordem' => 1,
        'activo' => true,
    ]);
    $classe = Classe::create([
        'nome' => '12ª Classe',
        'nivel_ensino' => 'Ensino Médio Próprio',
        'ordem' => 12,
        'emite_certificado' => true,
    ]);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
        'nivel_ensino_id' => $nivel->id,
    ]);
    $turno = Turno::create(['nome' => 'Manhã Próprio']);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);

    $classeAnterior = Classe::create([
        'nome' => '11ª Classe',
        'nivel_ensino' => 'Ensino Médio Próprio',
        'ordem' => 11,
    ]);
    $cursoClasseAnterior = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classeAnterior->id,
        'nivel_ensino_id' => $nivel->id,
    ]);
    $cursoClasseTurnoAnterior = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasseAnterior->id,
        'turno_id' => $turno->id,
    ]);
    $classeAnteriorSemNotas = Classe::create([
        'nome' => '10ª Classe',
        'nivel_ensino' => 'Ensino Médio Próprio',
        'ordem' => 10,
    ]);
    $cursoClasseAnteriorSemNotas = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classeAnteriorSemNotas->id,
        'nivel_ensino_id' => $nivel->id,
    ]);
    $cursoClasseTurnoAnteriorSemNotas = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasseAnteriorSemNotas->id,
        'turno_id' => $turno->id,
    ]);

    $anoLectivo = createSolicitacaoDocumentoTestAnoLectivo();
    $candidato = Candidato::create([
        'nome' => 'Aluno Tutela Própria',
        'bi' => 'BI-'.Str::uuid(),
        'numero_estudante' => 'EST-'.Str::uuid(),
        'telefone' => '900000001',
        'email' => 'aluno-tutela-propria@example.com',
        'genero' => 'M',
        'nacionalidade' => 'Angolana',
        'naturalidade' => 'Luanda',
        'filiacao' => 'Filiacao Teste',
        'data_nascimento' => '2000-01-01',
        'municipio' => 'Luanda',
        'morada' => 'Luanda',
    ]);
    $inscricao = Inscricao::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'candidato_id' => $candidato->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'status' => 'aprovado',
    ]);
    $user = User::factory()->create([
        'nome' => 'Aluno Tutela Própria',
        'instituicao_id' => $colegio->id,
    ]);
    $user->assignRole(Role::findOrCreate('Aluno', 'tenant'));
    $aluno = Aluno::create([
        'user_id' => $user->id,
        'inscricao_id' => $inscricao->id,
        'instituicao_id' => $colegio->id,
        'situacao' => 'activo',
    ]);

    $turmaActual = Turma::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'nome' => '12ª Turma Própria',
        'sala' => 'Sala 12',
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $turmaAnterior = Turma::create([
        'curso_classe_turno_id' => $cursoClasseTurnoAnterior->id,
        'nome' => '11ª Turma Própria',
        'sala' => 'Sala 11',
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $turmaAnteriorSemNotas = Turma::create([
        'curso_classe_turno_id' => $cursoClasseTurnoAnteriorSemNotas->id,
        'nome' => '10ª Turma Própria',
        'sala' => 'Sala 10',
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $turmaAlunoAnteriorSemNotas = TurmaAluno::create([
        'turma_id' => $turmaAnteriorSemNotas->id,
        'aluno_id' => $aluno->id,
        'activo' => true,
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $turmaAlunoAnteriorSemNotas->forceFill(['situacao' => 'concluido'])->save();
    $turmaAlunoAnterior = TurmaAluno::create([
        'turma_id' => $turmaAnterior->id,
        'aluno_id' => $aluno->id,
        'activo' => true,
        'ano_lectivo_id' => $anoLectivo->id,
    ]);
    $turmaAlunoAnterior->forceFill(['situacao' => 'concluido'])->save();
    TurmaAluno::create([
        'turma_id' => $turmaActual->id,
        'aluno_id' => $aluno->id,
        'activo' => true,
        'ano_lectivo_id' => $anoLectivo->id,
    ]);

    $professorUser = User::factory()->create(['instituicao_id' => $colegio->id]);
    $professor = Professor::create([
        'user_id' => $professorUser->id,
        'especialidade' => 'Geral',
    ]);
    $disciplinaAnterior = Disciplina::create([
        'nome' => 'Matemática 11ª '.Str::uuid(),
        'sigla' => Str::upper(Str::random(6)),
        'carga_horaria' => 1,
    ]);
    $classeTurnoDisciplinaAnterior = ClasseTurnoDisciplina::create([
        'curso_classe_turno_id' => $cursoClasseTurnoAnterior->id,
        'disciplina_id' => $disciplinaAnterior->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'carga_horaria' => 1,
        'tem_professor' => true,
    ]);
    $turmaDisciplinaProfessorAnterior = TurmaDisciplinaProfessor::create([
        'classe_turno_disciplina_id' => $classeTurnoDisciplinaAnterior->id,
        'turma_id' => $turmaAnterior->id,
        'professor_id' => $professor->id,
    ]);
    Nota::create([
        'turma_aluno_id' => $turmaAlunoAnterior->id,
        'turma_disciplina_professor_id' => $turmaDisciplinaProfessorAnterior->id,
        'periodo' => 3,
        'media_final' => 14,
    ]);

    $disciplinaAnteriorSemNotas = Disciplina::create([
        'nome' => 'Matemática 10ª '.Str::uuid(),
        'sigla' => Str::upper(Str::random(6)),
        'carga_horaria' => 1,
    ]);
    $classeTurnoDisciplinaAnteriorSemNotas = ClasseTurnoDisciplina::create([
        'curso_classe_turno_id' => $cursoClasseTurnoAnteriorSemNotas->id,
        'disciplina_id' => $disciplinaAnteriorSemNotas->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'carga_horaria' => 1,
        'tem_professor' => true,
    ]);
    TurmaDisciplinaProfessor::create([
        'classe_turno_disciplina_id' => $classeTurnoDisciplinaAnteriorSemNotas->id,
        'turma_id' => $turmaAnteriorSemNotas->id,
        'professor_id' => $professor->id,
    ]);

    expect(collect(app(ElegibilidadeDocumentoService::class)->classesDisponiveisParaDeclaracao($aluno))
        ->pluck('id')
        ->all())->toBe([$classeAnterior->id]);

    $this->actingAs($user);

    $this->get('/dashboard/solicitacoes-documentos')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('classes_disponiveis.0.id', $classeAnterior->id)
            ->has('classes_disponiveis', 1));

    $this->post('/dashboard/solicitacoes-documentos', [
        'tipo_documento' => 'declaracao_com_notas',
        'classe_id' => $classeAnterior->id,
        'motivo' => 'Comprovar aproveitamento escolar',
    ])->assertRedirect('/dashboard/solicitacoes-documentos');

    $this->assertDatabaseHas('solicitacoes_documentos', [
        'aluno_id' => $aluno->id,
        'tipo_documento' => 'declaracao_com_notas',
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
    ]);
});

it('does not forward certificates without an active shared tutor', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Encaminhamento',
        'sigla' => 'CE',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $instituto = Instituicao::create([
        'nome' => 'Instituto Encaminhamento',
        'sigla' => 'IE',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $certificado = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado pendente',
        'status' => 'pendente',
    ]);

    $declaracao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Declaração pendente',
        'status' => 'pendente',
    ]);

    $user = User::factory()->create([
        'nome' => 'Secretaria do Colégio',
        'email' => 'secretaria-encaminhamento@example.com',
        'instituicao_id' => $colegio->id,
    ]);
    $user->assignRole(Role::findOrCreate('Secretaria', 'tenant'));
    $this->actingAs($user);

    $this->post('/dashboard/solicitacoes-documentos/encaminhar-certificados')
        ->assertRedirect()
        ->assertSessionHas('success', 'Não existem certificados aprovados e pagos prontos para encaminhar.');

    expect($certificado->fresh()->data_encaminhamento)->toBeNull()
        ->and($declaracao->fresh()->data_encaminhamento)->toBeNull();
});

it('blocks approval of a certificate request when the student has no final grades', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $instituto = Instituicao::create([
        'nome' => 'Instituto Tutor',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $aluno = createCompleteSolicitacaoDocumentoTestAluno(User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]));
    $classe = $aluno->inscricao->cursoClasseTurno->cursoClasse->classe;
    $classe->update(['emite_certificado' => true]);
    $turma = Turma::create([
        'curso_classe_turno_id' => $aluno->inscricao->cursoClasseTurno->id,
        'nome' => 'Turma de Certificação',
        'ano_lectivo_id' => $aluno->inscricao->ano_lectivo_id,
    ]);
    TurmaAluno::create([
        'turma_id' => $turma->id,
        'aluno_id' => $aluno->id,
        'activo' => true,
        'ano_lectivo_id' => $aluno->inscricao->ano_lectivo_id,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'turma_id' => $turma->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Conclusão do curso',
        'status' => 'pago',
        'estado_pagamento' => 'pago',
    ]);

    $secretaria = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $secretaria->assignRole(Role::findOrCreate('Secretaria', 'tenant'));
    $this->actingAs($secretaria);

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/decidir', [
        'decisao' => 'aprovado',
    ])->assertRedirect()->assertSessionHasErrors('decisao');

    expect($solicitacao->fresh()->status)->toBe('pago')
        ->and($solicitacao->fresh()->estado_pagamento)->toBe('pago')
        ->and($solicitacao->fresh()->data_aprovacao)->toBeNull();
});

it('requires payment before the college can approve a document request', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Pagamento Primeiro',
        'sigla' => 'CPP',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Declaração para matrícula',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
    ]);
    $secretaria = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $secretaria->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    $this->actingAs($secretaria)
        ->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/decidir', [
            'decisao' => 'aprovado',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['decisao' => 'Registe o pagamento antes de aprovar este pedido.']);

    expect($solicitacao->fresh()->data_aprovacao)->toBeNull()
        ->and($solicitacao->fresh()->status)->toBe('pendente');
});

it('allows the college to approve a document request after payment is confirmed', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Aprovação Após Pagamento',
        'sigla' => 'CAAP',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Declaração para matrícula',
        'status' => 'pago',
        'estado_pagamento' => 'pago',
        'data_pagamento_confirmado' => now(),
    ]);
    $secretaria = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $secretaria->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    $this->actingAs($secretaria)
        ->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/decidir', [
            'decisao' => 'aprovado',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($solicitacao->fresh()->status)->toBe('aprovado')
        ->and($solicitacao->fresh()->data_aprovacao)->not->toBeNull();
});

it('blocks approval of a declaration with grades when the student has no turma in the requested class', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $aluno = createCompleteSolicitacaoDocumentoTestAluno(User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]));
    $classe = Classe::create([
        'nome' => 'Classe sem turma',
        'ordem' => 10,
    ]);
    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_com_notas',
        'classe_id' => $classe->id,
        'motivo' => 'Comprovar aproveitamento escolar',
        'status' => 'pendente',
    ]);

    $secretaria = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $secretaria->assignRole(Role::findOrCreate('Secretaria', 'tenant'));
    $this->actingAs($secretaria);

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/decidir', [
        'decisao' => 'aprovado',
    ])->assertRedirect()->assertSessionHasErrors('decisao');

    expect($solicitacao->fresh()->status)->toBe('pendente')
        ->and($solicitacao->fresh()->data_aprovacao)->toBeNull();
});

it('allows the responsible institute to confirm a mirrored certificate was delivered to the college', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $instituto = Instituicao::create([
        'nome' => 'Instituto Tutor',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tenant_tutor_id' => 'instituto-tutor',
        'tenant_origem_id' => 'colegio-origem',
        'solicitacao_origem_id' => (string) Str::uuid(),
        'tipo_documento' => 'certificado',
        'motivo' => 'Conclusão do curso',
        'status' => 'pronto',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'emitido',
        'data_emissao' => now(),
    ]);

    $director = User::factory()->create([
        'instituicao_id' => $instituto->id,
    ]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));
    $this->actingAs($director);

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/entregar-ao-colegio')
        ->assertRedirect();

    expect($solicitacao->fresh()->status)->toBe('pronto')
        ->and($solicitacao->fresh()->estado_tutela)->toBe('recebido_colegio')
        ->and($solicitacao->fresh()->data_recebimento_colegio)->not->toBeNull()
        ->and($solicitacao->fresh()->data_levantamento)->toBeNull();
});

it('forbids the originating college from marking a mirrored certificate as delivered', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $instituto = Instituicao::create([
        'nome' => 'Instituto Tutor',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tenant_tutor_id' => 'instituto-tutor',
        'tenant_origem_id' => 'colegio-origem',
        'solicitacao_origem_id' => (string) Str::uuid(),
        'tipo_documento' => 'certificado',
        'motivo' => 'Conclusão do curso',
        'status' => 'pronto',
        'estado_tutela' => 'emitido',
        'data_emissao' => now(),
    ]);

    $director = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));
    $this->actingAs($director);

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/marcar-levantado')
        ->assertForbidden();

    expect($solicitacao->fresh()->status)->toBe('pronto')
        ->and($solicitacao->fresh()->estado_tutela)->toBe('emitido')
        ->and($solicitacao->fresh()->data_levantamento)->toBeNull();
});

it('allows the originating college to mark an externally tutored certificate as delivered', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $instituto = Instituicao::create([
        'nome' => 'Instituto Tutor',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Conclusão do curso',
        'status' => 'pronto',
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pago',
        'data_pagamento_confirmado' => now(),
        'estado_tutela' => 'disponivel',
        'data_emissao' => now(),
    ]);

    $secretaria = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $secretaria->assignRole(Role::findOrCreate('Secretaria', 'tenant'));
    $this->actingAs($secretaria);

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/marcar-levantado')
        ->assertRedirect();

    expect($solicitacao->fresh()->status)->toBe('entregue')
        ->and($solicitacao->fresh()->estado_tutela)->toBe('entregue')
        ->and($solicitacao->fresh()->data_levantamento)->not->toBeNull();
});

it('sends an unpaid pending request to the tutor as a direct college request', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Envio Antecipado',
        'sigla' => 'CEA',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto de Envio Antecipado',
        'sigla' => 'IEA',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $curso = Curso::create([
        'nome' => 'Curso de Envio Antecipado',
        'duracao_anos' => 3,
        'descricao' => 'Curso para testar encaminhamento antecipado.',
        'status' => 1,
    ]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituto->id,
        'duracao_anos' => 3,
    ]);
    CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_tutela' => 'propria',
    ]);
    CursoTuteladoShared::create([
        'tenant_tutor_id' => (string) $this->tenant->getKey(),
        'tenant_tutelado_id' => (string) $this->tenant->getKey(),
        'curso_tutelado_tutelado_id' => (string) Str::uuid(),
        'curso_id' => $curso->id,
        'curso_nome' => $curso->nome,
        'duracao_anos' => 3,
        'status' => 'activo',
    ]);
    $pedido = SolicitacaoDocumento::create([
        'curso_id' => $curso->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'origem_solicitacao' => 'aluno',
        'motivo' => 'Continuidade dos estudos',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
    ]);
    $director = User::factory()->create(['instituicao_id' => $colegio->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->post('/dashboard/solicitacoes-documentos/'.$pedido->id.'/enviar-para-tutela')
        ->assertRedirect();

    $espelho = SolicitacaoDocumento::query()
        ->where('tenant_origem_id', (string) $this->tenant->getKey())
        ->where('solicitacao_origem_id', $pedido->getKey())
        ->firstOrFail();

    expect($espelho->pedidoDirectoDoColegio())->toBeTrue()
        ->and($espelho->origem_solicitacao)->toBe('colegio')
        ->and($espelho->pagamento_dispensado)->toBeTrue()
        ->and($espelho->status)->toBe(SolicitacaoDocumento::STATUS_PENDENTE)
        ->and($espelho->estado_pagamento)->toBe('pendente')
        ->and($espelho->data_aprovacao)->toBeNull()
        ->and($espelho->data_pagamento_confirmado)->toBeNull()
        ->and($espelho->estado_tutela)->toBe('solicitado')
        ->and($pedido->fresh()->origem_solicitacao)->toBe('aluno')
        ->and($pedido->fresh()->encaminhado_para_tutela)->toBeTrue();
});

it('keeps unpaid requests out of the approved-and-paid batch', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Envio em Lote',
        'sigla' => 'CEL',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto do Envio em Lote',
        'sigla' => 'IEL',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $pago = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido pago para envio em lote',
        'status' => 'aprovado',
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pago',
    ]);
    SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido ainda não pago',
        'status' => 'aprovado',
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pendente',
    ]);
    $encaminhamento = Mockery::mock(EnviarCertificadoParaTutela::class);
    $encaminhamento->shouldReceive('handle')
        ->once()
        ->withArgs(fn (...$argumentos): bool => $argumentos[0]->is($pago) && $argumentos[1] === false)
        ->andReturnTrue();

    $quantidade = (new EncaminharCertificadosParaTutela($encaminhamento))->handle($colegio->id);

    expect($quantidade)->toBe(1);
});

it('requires approval and payment before notifying the student or recording collection', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Entrega Protegida',
        'sigla' => 'CEP',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto de Entrega Protegida',
        'sigla' => 'IEP',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $pedido = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Entrega ainda sem pagamento',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'recebido_colegio',
    ]);
    $secretaria = User::factory()->create(['instituicao_id' => $colegio->id]);
    $secretaria->assignRole(Role::findOrCreate('Secretaria', 'tenant'));
    $this->actingAs($secretaria, 'tenant');

    $this->post('/dashboard/solicitacoes-documentos/'.$pedido->id.'/disponibilizar-para-levantamento')
        ->assertStatus(422)
        ->assertSeeText('Falta aprovar e registar o pagamento antes de avisar o aluno.');

    $pedido->forceFill(['estado_tutela' => 'disponivel'])->save();
    $this->post('/dashboard/solicitacoes-documentos/'.$pedido->id.'/marcar-levantado')
        ->assertStatus(422)
        ->assertSeeText('Falta aprovar e registar o pagamento antes de registar o levantamento.');

    expect($pedido->fresh()->data_levantamento)->toBeNull()
        ->and($pedido->fresh()->estado_tutela)->toBe('disponivel');
});

it('allows an approved and paid legacy tutor delivery to be made available without recording collection', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Entrega Legada',
        'sigla' => 'CEL',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto de Entrega Legada',
        'sigla' => 'IEL',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $pedido = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Documento recebido do instituto',
        'status' => 'entregue',
        'estado_tutela' => 'entregue',
        'estado_pagamento' => 'pago',
        'data_aprovacao' => now(),
        'data_pagamento_confirmado' => now(),
        'data_emissao' => now(),
    ]);
    $secretaria = User::factory()->create(['instituicao_id' => $colegio->id]);
    $secretaria->assignRole(Role::findOrCreate('Secretaria', 'tenant'));
    $this->actingAs($secretaria, 'tenant');

    $this->get('/dashboard/solicitacoes-documentos/colegio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('solicitacoes.0.fluxo_status', 'recebido_colegio')
            ->where('solicitacoes.0.status', 'aprovado')
            ->where('solicitacoes.0.status_aluno', 'aprovado_pago')
            ->where('solicitacoes.0.can_decidir', false)
            ->where('solicitacoes.0.can_aprovar', false)
        );

    $this->post('/dashboard/solicitacoes-documentos/'.$pedido->id.'/disponibilizar-para-levantamento')
        ->assertRedirect();

    expect($pedido->fresh()->estado_tutela)->toBe('disponivel')
        ->and($pedido->fresh()->data_pronto)->not->toBeNull()
        ->and($pedido->fresh()->data_levantamento)->toBeNull();

    $this->get('/dashboard/solicitacoes-documentos/colegio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('solicitacoes.0.fluxo_status', 'disponivel')
            ->where('solicitacoes.0.status_aluno', 'aprovado_pago')
            ->where('solicitacoes.0.can_marcar_levantado', true)
        );

    $this->post('/dashboard/solicitacoes-documentos/'.$pedido->id.'/marcar-levantado')
        ->assertRedirect();

    expect($pedido->fresh()->estado_tutela)->toBe('entregue')
        ->and($pedido->fresh()->data_levantamento)->not->toBeNull();
});

it('allows the college to confirm receipt before payment is registered', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Recepção',
        'sigla' => 'CR',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto de Recepção',
        'sigla' => 'IR',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $pedido = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Recepção antes do pagamento',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'emitido',
    ]);
    $director = User::factory()->create(['instituicao_id' => $colegio->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->post('/dashboard/solicitacoes-documentos/'.$pedido->id.'/receber-no-colegio')
        ->assertRedirect();

    expect($pedido->fresh()->estado_tutela)->toBe('recebido_colegio')
        ->and($pedido->fresh()->estado_pagamento)->toBe('pendente');
});

it('deletes a requested tutor mirror when the college rejects the request', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio que Cancela',
        'sigla' => 'CC',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto que Recebe Cancelamento',
        'sigla' => 'IRC',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $tenantId = (string) $this->tenant->getKey();
    $pedido = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido enviado para a tutela',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'solicitado',
        'tenant_tutor_id' => $tenantId,
        'data_encaminhamento' => now(),
    ]);
    $espelho = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Espelho para cancelamento',
        'origem_solicitacao' => 'colegio',
        'pagamento_dispensado' => true,
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'solicitado',
        'tenant_tutor_id' => $tenantId,
        'tenant_origem_id' => $tenantId,
        'solicitacao_origem_id' => $pedido->getKey(),
    ]);
    $pedido->update(['solicitacao_tutora_id' => $espelho->getKey()]);
    $director = User::factory()->create(['instituicao_id' => $colegio->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->post('/dashboard/solicitacoes-documentos/'.$pedido->id.'/decidir', [
            'decisao' => 'rejeitado',
        ])
        ->assertRedirect();

    expect(SolicitacaoDocumento::query()->find($espelho->getKey()))->toBeNull()
        ->and($pedido->fresh()->status)->toBe('rejeitado')
        ->and($pedido->fresh()->data_encaminhamento)->toBeNull()
        ->and($pedido->fresh()->estado_tutela)->toBeNull()
        ->and($pedido->fresh()->solicitacao_tutora_id)->toBeNull();
});

it('prevents rejection after the tutor has issued the document', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio após Emissão',
        'sigla' => 'CAE',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto após Emissão',
        'sigla' => 'IAE',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $pedido = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido já emitido pela tutela',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'emitido',
    ]);
    $director = User::factory()->create(['instituicao_id' => $colegio->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->post('/dashboard/solicitacoes-documentos/'.$pedido->id.'/decidir', [
            'decisao' => 'rejeitado',
        ])
        ->assertStatus(422)
        ->assertSeeText('O documento já foi emitido pela tutela; não é possível rejeitar este pedido.');

    expect($pedido->fresh()->status)->toBe('pendente');
});

it('keeps the college status unchanged when synchronizing tutor state and protects direct mirror fields', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Sincronização Directa',
        'sigla' => 'CSD',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto de Sincronização Directa',
        'sigla' => 'ISD',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $tenantId = (string) $this->tenant->getKey();
    $pedido = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'origem_solicitacao' => 'aluno',
        'motivo' => 'Sincronização de estados',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'solicitado',
        'tenant_tutor_id' => $tenantId,
    ]);
    $espelho = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'origem_solicitacao' => 'colegio',
        'motivo' => 'Espelho para sincronização',
        'pagamento_dispensado' => true,
        'status' => 'entregue',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'entregue',
        'numero_registro_tutora' => 'REG/SYNC/1',
        'data_emissao' => now(),
        'data_pronto' => now(),
        'data_levantamento' => now(),
        'tenant_tutor_id' => $tenantId,
        'tenant_origem_id' => $tenantId,
        'solicitacao_origem_id' => $pedido->getKey(),
    ]);
    $pedido->update(['solicitacao_tutora_id' => $espelho->getKey()]);

    (new SincronizarEstadoCertificado(
        $tenantId,
        $tenantId,
        (string) $espelho->getKey(),
        (string) $pedido->getKey(),
    ))->handle();

    expect($pedido->fresh()->status)->toBe('pendente')
        ->and($pedido->fresh()->data_levantamento)->toBeNull()
        ->and($pedido->fresh()->estado_tutela)->toBe('entregue')
        ->and($pedido->fresh()->numero_registro_tutora)->toBe('REG/SYNC/1')
        ->and($pedido->fresh()->data_emissao)->not->toBeNull();

    $pedido->forceFill([
        'status' => 'aprovado',
        'estado_pagamento' => 'pago',
        'data_aprovacao' => now(),
        'data_pagamento_confirmado' => now(),
        'estado_tutela' => 'solicitado',
    ])->save();
    $espelho->forceFill([
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'data_aprovacao' => null,
        'data_pagamento_confirmado' => null,
        'data_levantamento' => null,
        'estado_tutela' => 'solicitado',
    ])->save();

    (new SincronizarEstadoCertificadoNaTutela(
        $tenantId,
        $tenantId,
        (string) $pedido->getKey(),
        (string) $espelho->getKey(),
    ))->handle();

    expect($espelho->fresh()->status)->toBe('pendente')
        ->and($espelho->fresh()->estado_pagamento)->toBe('pendente')
        ->and($espelho->fresh()->data_aprovacao)->toBeNull()
        ->and($espelho->fresh()->data_pagamento_confirmado)->toBeNull();
});

it('exposes the student-facing state independently from tutor state on the college page', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio do Payload A',
        'sigla' => 'CPA',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto do Payload B',
        'sigla' => 'IPB',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $pedido = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido aguardando acção da tutela',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'estado_tutela' => 'solicitado',
        'data_encaminhamento' => now(),
    ]);
    $director = User::factory()->create(['instituicao_id' => $colegio->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/solicitacoes-documentos/colegio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('solicitacoes.0.aprovado', false)
            ->where('solicitacoes.0.pago', false)
            ->where('solicitacoes.0.status_aluno', 'aguarda_pagamento')
            ->where('solicitacoes.0.fluxo_status', 'solicitado_tutela')
            ->where('solicitacoes.0.id', $pedido->getKey())
        );
});
