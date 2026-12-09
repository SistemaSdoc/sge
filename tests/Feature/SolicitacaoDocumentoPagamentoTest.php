<?php

use App\Actions\Tenant\Pagamento\GerarRecibo;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\AnoLectivo;
use App\Models\Tenant\Candidato;
use App\Models\Tenant\Classe;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Documento;
use App\Models\Tenant\Inscricao;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\ItemPagavel;
use App\Models\Tenant\NivelEnsino;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Notifications\PagamentoConfirmadoNotification;
use App\Services\Tenant\PropinaNotificacaoService;
use App\Services\Tenant\VerificadorPropinaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(fn () => prepareSolicitacaoDocumentoTestTenant($this));

afterEach(fn () => cleanupSolicitacaoDocumentoTestTenant($this));

it('secretaria can mark a solicitacao as paid and student receives notification', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Pagamento',
        'sigla' => 'CP',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $alunoUser = User::factory()->create([
        'nome' => 'Aluno Pago',
        'email' => 'aluno-pago@example.com',
        'instituicao_id' => $colegio->id,
    ]);

    // Criar cadeia mínima para Inscricao/Aluno
    $curso = Curso::create(['nome' => 'Curso X', 'duracao_anos' => 3, 'descricao' => 'x', 'status' => 1]);
    $instituicaoCurso = InstituicaoCurso::create(['curso_id' => $curso->id, 'instituicao_id' => $colegio->id, 'duracao_anos' => 3]);
    $cursoTutelado = CursoTutelado::create(['instituicao_curso_id' => $instituicaoCurso->id, 'instituicao_tutora_id' => $colegio->id]);
    $nivel = NivelEnsino::create(['nome' => 'Ensino', 'ordem' => 1, 'activo' => true]);
    $classe = Classe::create(['nome' => '10ª', 'nivel_ensino' => 'Ensino', 'ordem' => 10]);
    $cursoClasse = CursoClasse::create(['curso_tutelado_id' => $cursoTutelado->id, 'classe_id' => $classe->id, 'nivel_ensino_id' => $nivel->id]);
    $turno = Turno::create(['nome' => 'Manhã']);
    $cursoClasseTurno = CursoClasseTurno::create(['turno_id' => $turno->id, 'curso_classe_id' => $cursoClasse->id]);
    $anoLectivo = AnoLectivo::create(['nome' => '2025/2026', 'data_inicio' => now()->subYear(), 'data_fim' => now(), 'activo' => true, 'estado' => 'em_curso']);
    $candidato = Candidato::create(['nome' => 'Cand', 'bi' => '000', 'numero_estudante' => Str::uuid(), 'telefone' => '000', 'email' => 'cand@example.com']);
    $inscricao = Inscricao::create(['curso_classe_turno_id' => $cursoClasseTurno->id, 'candidato_id' => $candidato->id, 'ano_lectivo_id' => $anoLectivo->id, 'status' => 'aprovado']);

    $aluno = Aluno::create([
        'user_id' => $alunoUser->id,
        'inscricao_id' => $inscricao->id,
        'situacao' => 'activo',
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_aprovadora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao',
        'motivo' => 'Teste pagamento',
        'status' => 'pendente',
        'numero_processo' => '00010/2026',
        'data_solicitacao' => now(),
        'estado_pagamento' => 'pendente',
    ]);

    $role = Role::findOrCreate('Secretaria', 'tenant');

    $user = User::factory()->create([
        'nome' => 'Secretaria CO',
        'email' => 'secretaria-colegio@example.com',
        'instituicao_id' => $colegio->id,
    ]);
    $user->assignRole($role);

    $this->actingAs($user);

    $response = $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/marcar-pago');

    $response->assertRedirect();

    expect($solicitacao->fresh()->estado_pagamento)->toBe('pago');

    $alunoUser->refresh();

    // Verifica diretamente na tabela de notifications para evitar diferenças de instância
    $notificationsCount = DB::table('notifications')
        ->where('notifiable_type', User::class)
        ->where('notifiable_id', $alunoUser->id)
        ->where('type', PagamentoConfirmadoNotification::class)
        ->count();

    expect($notificationsCount)->toBeGreaterThan(0);
});

it('institute can manually confirm payment for its own certificate request', function () {
    $instituto = Instituicao::create([
        'nome' => 'Instituto Pagamento Manual',
        'sigla' => 'IPM',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $instituto->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_aprovadora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido próprio do instituto',
        'status' => 'aprovado',
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pendente',
    ]);

    $user = User::factory()->create([
        'nome' => 'Director Instituto',
        'email' => 'director-instituto-pagamento@example.com',
        'instituicao_id' => $instituto->id,
    ]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($user)
        ->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/marcar-pago')
        ->assertRedirect();

    expect($solicitacao->fresh()->estado_pagamento)->toBe('pago');
});

it('institute cannot manually confirm payment for a college request', function () {
    $instituto = Instituicao::create([
        'nome' => 'Instituto Tutor',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $colegio = Instituicao::create([
        'nome' => 'Colégio de Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_aprovadora_id' => $colegio->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido tutelado do colégio',
        'status' => 'aprovado',
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pendente',
    ]);

    $user = User::factory()->create([
        'nome' => 'Director Instituto Tutor',
        'email' => 'director-instituto-tutor@example.com',
        'instituicao_id' => $instituto->id,
    ]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($user)
        ->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/marcar-pago')
        ->assertUnprocessable();

    expect($solicitacao->fresh()->estado_pagamento)->toBe('pendente');
});

it('allows a previously paid document fee to be used for a new request', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Certificados',
        'sigla' => 'CC',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $alunoUser = User::factory()->create([
        'nome' => 'Aluno Certificado',
        'email' => 'aluno-certificado@example.com',
        'instituicao_id' => $colegio->id,
    ]);

    $curso = Curso::create(['nome' => 'Curso Certificado', 'duracao_anos' => 3, 'descricao' => 'Teste', 'status' => 1]);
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
    $nivel = NivelEnsino::create(['nome' => 'Ensino', 'ordem' => 1, 'activo' => true]);
    $classe = Classe::create([
        'nome' => '12ª',
        'nivel_ensino' => 'Ensino',
        'ordem' => 12,
        'emite_certificado' => true,
    ]);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
        'nivel_ensino_id' => $nivel->id,
    ]);
    $turno = Turno::create(['nome' => 'Manhã']);
    $cursoClasseTurno = CursoClasseTurno::create([
        'turno_id' => $turno->id,
        'curso_classe_id' => $cursoClasse->id,
    ]);
    $anoLectivo = AnoLectivo::create([
        'nome' => '2025/2026',
        'data_inicio' => now()->subYear(),
        'data_fim' => now(),
        'activo' => true,
        'estado' => 'em_curso',
    ]);
    $candidato = Candidato::create([
        'nome' => 'Aluno Certificado',
        'bi' => '123456789AA001',
        'numero_estudante' => Str::uuid(),
        'telefone' => '999000111',
        'email' => 'candidato-certificado@example.com',
    ]);
    $inscricao = Inscricao::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'candidato_id' => $candidato->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'status' => 'aprovado',
    ]);
    $aluno = Aluno::create([
        'user_id' => $alunoUser->id,
        'inscricao_id' => $inscricao->id,
        'situacao' => 'activo',
    ]);
    $itemPagavel = ItemPagavel::create([
        'instituicao_id' => $colegio->id,
        'nome' => 'Emissão de certificado',
        'tipo' => 'documento',
        'valor' => 5000,
        'frequencia' => 'unico',
        'ativo' => true,
    ]);
    Documento::create([
        'item_pagavel_id' => $itemPagavel->id,
        'instituicao_id' => $colegio->id,
        'subtipo' => 'certificado',
        'ativo' => true,
    ]);
    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Conclusão do curso',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
    ]);

    $secretaria = User::factory()->create([
        'instituicao_id' => $colegio->id,
    ]);
    $secretaria->assignRole(Role::findOrCreate('Secretaria', 'tenant'));
    Notification::fake();
    $recibo = Mockery::mock(GerarRecibo::class);
    $recibo->shouldReceive('handle')->twice()->andReturn('recibos/teste.pdf');
    app()->instance(GerarRecibo::class, $recibo);

    $verificador = Mockery::mock(VerificadorPropinaService::class);
    $verificador->shouldReceive('pendenciasDoAluno')->times(3)->andReturn([]);
    app()->instance(VerificadorPropinaService::class, $verificador);

    $notificador = Mockery::mock(PropinaNotificacaoService::class);
    $notificador->shouldReceive('resolverSePropinaEmDia')->twice();
    app()->instance(PropinaNotificacaoService::class, $notificador);

    $this->actingAs($secretaria, 'tenant')
        ->post(route('tenant.dashboard.pagamentos.store'), [
            'aluno_id' => $aluno->id,
            'data_pagamento' => now()->toDateString(),
            'metodo' => 'dinheiro',
            'itens' => [[
                'item_pagavel_id' => $itemPagavel->id,
                'ano' => now()->year,
            ]],
        ])
        ->assertRedirect(route('tenant.dashboard.pagamentos.index'));

    $pagamentoId = DB::table('pagamentos')->value('id');

    $this->assertDatabaseHas('pagamento_itens', [
        'pagamento_id' => $pagamentoId,
        'solicitacao_documento_id' => $solicitacao->id,
    ]);
    $this->assertDatabaseHas('solicitacoes_documentos', [
        'id' => $solicitacao->id,
        'estado_pagamento' => 'pago',
        'status' => 'pendente',
        'pagamento_id' => $pagamentoId,
    ]);
    Notification::assertSentTo($alunoUser, PagamentoConfirmadoNotification::class);

    $this->post(route('tenant.dashboard.solicitacoes-documentos.decidir', $solicitacao), [
        'decisao' => 'aprovado',
    ])->assertRedirect();

    expect($solicitacao->fresh()->fluxo_status)->toBe('pronto_tutela');

    $solicitacao->forceFill([
        'status' => SolicitacaoDocumento::STATUS_ENTREGUE,
        'data_levantamento' => now(),
    ])->save();

    $segundaSolicitacao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Segunda via',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
    ]);

    $this->get(route('tenant.dashboard.pagamentos.create', ['aluno_id' => $aluno->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/pagamentos/create')
            ->where('itensPagaveis.0.tipo', 'documento')
            ->where('itensPagaveis.0.tem_solicitacao_documento_pendente', true)
            ->where('paidRecord.'.$itemPagavel->id, [0]));

    $this->post(route('tenant.dashboard.pagamentos.store'), [
        'aluno_id' => $aluno->id,
        'data_pagamento' => now()->toDateString(),
        'metodo' => 'dinheiro',
        'itens' => [[
            'item_pagavel_id' => $itemPagavel->id,
            'ano' => now()->year,
        ]],
    ])->assertRedirect(route('tenant.dashboard.pagamentos.index'));

    $this->assertDatabaseHas('pagamento_itens', [
        'item_pagavel_id' => $itemPagavel->id,
        'solicitacao_documento_id' => $segundaSolicitacao->id,
    ]);
});

it('blocks creating a second active request for the same document type', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Duplicado',
        'sigla' => 'CD',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $alunoUser = User::factory()->create([
        'nome' => 'Aluno Duplicado',
        'email' => 'aluno-duplicado@example.com',
        'instituicao_id' => $colegio->id,
    ]);
    $alunoUser->assignRole(Role::findOrCreate('Aluno', 'tenant'));

    $curso = Curso::create(['nome' => 'Curso Duplicado', 'duracao_anos' => 3, 'descricao' => 'dup', 'status' => 1]);
    $instituicaoCurso = InstituicaoCurso::create(['curso_id' => $curso->id, 'instituicao_id' => $colegio->id, 'duracao_anos' => 3]);
    $cursoTutelado = CursoTutelado::create(['instituicao_curso_id' => $instituicaoCurso->id, 'instituicao_tutora_id' => $colegio->id]);
    $nivel = NivelEnsino::create(['nome' => 'Ensino', 'ordem' => 1, 'activo' => true]);
    $classe = Classe::create(['nome' => '10ª', 'nivel_ensino' => 'Ensino', 'ordem' => 10]);
    $cursoClasse = CursoClasse::create(['curso_tutelado_id' => $cursoTutelado->id, 'classe_id' => $classe->id, 'nivel_ensino_id' => $nivel->id]);
    $turno = Turno::create(['nome' => 'Manhã']);
    $cursoClasseTurno = CursoClasseTurno::create(['turno_id' => $turno->id, 'curso_classe_id' => $cursoClasse->id]);
    $anoLectivo = AnoLectivo::create(['nome' => '2025/2026', 'data_inicio' => now()->subYear(), 'data_fim' => now(), 'activo' => true, 'estado' => 'em_curso']);
    $candidato = Candidato::create(['nome' => 'Cand Dup', 'bi' => '999', 'numero_estudante' => Str::uuid(), 'telefone' => '999', 'email' => 'cand-dup@example.com']);
    $inscricao = Inscricao::create(['curso_classe_turno_id' => $cursoClasseTurno->id, 'candidato_id' => $candidato->id, 'ano_lectivo_id' => $anoLectivo->id, 'status' => 'aprovado']);

    $aluno = Aluno::create([
        'user_id' => $alunoUser->id,
        'inscricao_id' => $inscricao->id,
        'situacao' => 'activo',
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_aprovadora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao',
        'motivo' => 'Teste duplicado',
        'status' => 'pendente',
        'numero_processo' => '00011/2026',
        'data_solicitacao' => now(),
    ]);

    $response = $this->actingAs($alunoUser)
        ->post(route('tenant.dashboard.solicitacoes-documentos.store'), [
            'tipo_documento' => 'declaracao',
            'motivo' => 'Solicito novamente',
            'observacoes' => 'Pedido duplicado',
        ]);

    $response->assertSessionHasErrors(['tipo_documento']);
    expect($aluno->solicitacoesDocumentos()->where('tipo_documento', 'declaracao')->whereNotIn('status', ['entregue', 'rejeitado'])->count())->toBe(1);
});
