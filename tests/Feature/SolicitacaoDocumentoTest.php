<?php

use App\Actions\Tenant\SolicitacaoDocumento\EmitirSolicitacaoDocumento;
use App\Http\Controllers\Tenant\SolicitacaoDocumentoController;
use App\Http\Requests\Tenant\InstituicaoCurso\StoreDisciplinaRequest;
use App\Http\Requests\Tenant\StoreSolicitacaoDocumentoRequest;
use App\Models\Central\AnoLectivo;
use App\Models\Central\Curso;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\Candidato;
use App\Models\Tenant\Classe;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Disciplina;
use App\Models\Tenant\Inscricao;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\NivelEnsino;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Services\Tenant\Dashboards\DashboardDirectorService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
        'tipo_documento' => 'declaracao',
        'motivo' => 'Necessário para matrícula',
        'status' => 'pendente',
    ]);

    $pedidoColégio = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
        'motivo' => 'Necessário para matrícula',
        'status' => 'entregue',
    ]);

    $acoes = (new DashboardDirectorService)->obterAccoesPendentes($instituicao->id);

    expect(collect($acoes)->firstWhere('id', 'pending-solicitacoes-documentos')['count'])->toBe(2)
        ->and(collect($acoes)->firstWhere('id', 'pending-solicitacoes-documentos')['title'])->toBe('Solicitações de Documentos Pendentes');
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
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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

    $anoLectivo = AnoLectivo::create([
        'nome' => '2025/2026',
        'data_inicio' => now()->subYear(),
        'data_fim' => now(),
        'activo' => false,
        'estado' => 'encerrado',
    ]);

    $candidato = Candidato::create([
        'nome' => 'Aluno Teste',
        'bi' => '123456789AA000',
        'numero_estudante' => 'EST-'.Str::uuid(),
        'telefone' => '999000111',
        'email' => 'aluno-teste@example.com',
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
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
        'status' => 'pendente',
        'rupe_gerado_em' => null,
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
        'tipo_documento' => 'declaracao',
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
            ->where('solicitacoes_tuteladas.0.fluxo_status', 'solicitado_tutela')
            ->where('navegacao_documentos.0.key', 'emissao')
            ->where('navegacao_documentos.0.label', 'Pedidos para emitir')
            ->where('navegacao_documentos.0.active', false)
    );

    $this->get('/dashboard/solicitacoes-documentos/emissao')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/emissao/index')
            ->has('solicitacoes', 2)
            ->where('solicitacoes.0.can_marcar_pago', true)
            ->where('solicitacoes.1.can_decidir', true)
        );
});

it('offers and routes certificates only for an eligible final-year student', function () {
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
        'nome' => '12ª Classe',
        'nivel_ensino' => 'Ensino Médio',
        'ordem' => 12,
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
    $anoLectivo = AnoLectivo::create([
        'nome' => '2025/2026',
        'data_inicio' => now()->subYear(),
        'data_fim' => now(),
        'activo' => false,
        'estado' => 'encerrado',
    ]);
    $candidato = Candidato::create([
        'nome' => 'Aluno Finalista',
        'bi' => '123456789AA001',
        'numero_estudante' => 'EST-'.Str::uuid(),
        'telefone' => '999000112',
        'email' => 'finalista@example.com',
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
        'situacao' => 'activo',
    ]);

    $this->actingAs($user);

    $this->get('/dashboard/solicitacoes-documentos')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/aluno/index')
            ->where('pode_certificado', true)
            ->where('tipos.3.value', 'certificado')
        );

    $this->post('/dashboard/solicitacoes-documentos', [
        'tipo_documento' => 'certificado',
        'motivo' => 'Comprovar a conclusão do curso',
        'instituicao_emissora_id' => $colegio->id,
    ])->assertRedirect('/dashboard/solicitacoes-documentos');

    $this->assertDatabaseHas('solicitacoes_documentos', [
        'aluno_id' => $aluno->id,
        'tipo_documento' => 'certificado',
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
        'tipo_documento' => 'declaracao',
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

it('allows a college to decide a paid tutored certificate request', function () {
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
    ])->assertRedirect();

    expect($solicitacao->fresh()->status)->toBe('aprovado')
        ->and($solicitacao->fresh()->estado_pagamento)->toBe('pago')
        ->and($solicitacao->fresh()->data_aprovacao)->not->toBeNull();
});

it('allows the responsible institute to mark a mirrored certificate as delivered', function () {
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
        'instituicao_id' => $instituto->id,
    ]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));
    $this->actingAs($director);

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/marcar-levantado')
        ->assertRedirect();

    expect($solicitacao->fresh()->status)->toBe('entregue')
        ->and($solicitacao->fresh()->estado_tutela)->toBe('entregue')
        ->and($solicitacao->fresh()->data_levantamento)->not->toBeNull();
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
