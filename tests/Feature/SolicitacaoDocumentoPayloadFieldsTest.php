<?php

use App\Actions\Tenant\SolicitacaoDocumento\EmitirSolicitacaoDocumento;
use App\Http\Controllers\Tenant\SolicitacaoDocumentoController;
use App\Jobs\Tenant\SolicitacaoDocumento\SincronizarEstadoCertificadoNaTutela;
use App\Models\Central\AnoLectivo;
use App\Models\Central\Curso;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\User;
use App\Services\Tenant\CertificadosEmissaoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(fn () => prepareSolicitacaoDocumentoTestTenant($this));

afterEach(fn () => cleanupSolicitacaoDocumentoTestTenant($this));

it('keeps college-received tutelado requests visible in tutela history', function () {
    $instituto = Instituicao::create([
        'nome' => 'Instituto Histórico',
        'sigla' => 'IH',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    foreach (['recebido_colegio', 'disponivel', 'entregue'] as $indice => $estado) {
        SolicitacaoDocumento::create([
            'instituicao_tutora_id' => $instituto->id,
            'instituicao_emissora_id' => $instituto->id,
            'tenant_tutor_id' => (string) $this->tenant->getKey(),
            'tenant_origem_id' => (string) Str::uuid(),
            'solicitacao_origem_id' => (string) Str::uuid(),
            'tipo_documento' => 'certificado',
            'motivo' => 'Pedido devolvido ao fluxo do colégio',
            'status' => 'pago',
            'estado_tutela' => $estado,
            'data_encaminhamento' => now(),
            'created_at' => now()->subSeconds($indice),
        ]);
    }

    $director = User::factory()->create(['instituicao_id' => $instituto->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/solicitacoes-documentos/tutela?ver=historico')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/tutela/index')
            ->has('solicitacoes_tuteladas', 3)
            ->where('solicitacoes_tuteladas.0.estado_tutela', 'recebido_colegio')
            ->where('solicitacoes_tuteladas.1.estado_tutela', 'disponivel')
            ->where('solicitacoes_tuteladas.2.estado_tutela', 'entregue')
        );
});

it('syncs college-side delivery status transitions to the tutor tenant', function () {
    Bus::fake();
    $colegio = Instituicao::create([
        'nome' => 'Colégio de sincronização',
        'sigla' => 'CS',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $instituto = Instituicao::create([
        'nome' => 'Instituto de sincronização',
        'sigla' => 'IS',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tenant_tutor_id' => (string) Str::uuid(),
        'solicitacao_tutora_id' => (string) Str::uuid(),
        'tipo_documento' => 'certificado',
        'motivo' => 'Sincronização de estado',
        'status' => 'pago',
        'estado_tutela' => 'emitido',
    ]);

    $solicitacao->confirmarRecebimentoNoColegio();
    $solicitacao->disponibilizarParaLevantamento();
    $solicitacao->marcarComoLevantado();

    Bus::assertDispatchedTimes(SincronizarEstadoCertificadoNaTutela::class, 3);
    Bus::assertDispatched(
        SincronizarEstadoCertificadoNaTutela::class,
        fn (SincronizarEstadoCertificadoNaTutela $job): bool => $job->solicitacaoOrigemId === (string) $solicitacao->getKey()
            && $job->tenantOrigemId === (string) $this->tenant->getKey(),
    );
});

it('student listing contains only student-facing status fields', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Inst Teste',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create([
        'instituicao_id' => $instituicao->id,
    ]);
    $user->assignRole(Role::findOrCreate('Aluno', 'tenant'));

    $aluno = createCompleteSolicitacaoDocumentoTestAluno($user);

    SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Teste payload',
        'status' => 'pendente',
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'historico',
        'motivo' => 'Documento levantado',
        'status' => 'entregue',
        'data_levantamento' => now(),
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido rejeitado',
        'status' => 'rejeitado',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/aluno/index')
        ->has('solicitacoes', 3)
        ->where('solicitacoes', fn ($solicitacoes) => collect($solicitacoes)->pluck('status')->sort()->values()->all() === [
            'aguarda_pagamento',
            'entregue',
            'rejeitado',
        ])
        ->where('solicitacoes.0.estado_pagamento', 'pendente')
        ->missing('solicitacoes.0.responsavel_instituicao_id')
        ->missing('solicitacoes.0.can_decidir')
        ->missing('solicitacoes.0.can_marcar_pago')
        ->missing('solicitacoes.0.can_marcar_pronto')
        ->etc()
    );
});

it('hides tutela workflow details from the student while showing the simplified preparation status', function () {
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
    $user = User::factory()->create(['instituicao_id' => $colegio->id]);
    $user->assignRole(Role::findOrCreate('Aluno', 'tenant'));
    $aluno = createCompleteSolicitacaoDocumentoTestAluno($user);

    SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Continuidade dos estudos',
        'status' => 'aprovado',
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pago',
        'data_pagamento_confirmado' => now(),
        'data_encaminhamento' => now(),
        'estado_tutela' => 'entregue',
        'numero_registro_tutora' => 'REG/2026/001',
        'motivo_devolucao_tutela' => 'Informação interna',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->where('solicitacoes.0.fluxo_status', 'em_processamento')
        ->where('solicitacoes.0.estado_pagamento', 'pago')
        ->missing('solicitacoes.0.estado_tutela')
        ->missing('solicitacoes.0.motivo_devolucao_tutela')
        ->missing('solicitacoes.0.numero_registro_tutora')
        ->missing('solicitacoes.0.tutela_externa')
        ->etc()
    );
});

it('allows authorized tutor staff to download a generated tutelado PDF', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Emissor',
        'sigla' => 'IE',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $colegio = Instituicao::create([
        'nome' => 'Colégio Tutelado',
        'sigla' => 'CT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tenant_origem_id' => 'colegio-origem',
        'solicitacao_origem_id' => (string) Str::uuid(),
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado tutelado',
        'numero_processo' => '001/2026',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldReceive('gerarPdf')
        ->once()
        ->withArgs(fn (SolicitacaoDocumento $pedido): bool => $pedido->is($solicitacao))
        ->andReturn('%PDF-1.7 conteúdo de teste');
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $this->actingAs($user);

    $response = app(SolicitacaoDocumentoController::class)
        ->pdfEmitido($solicitacao, $gerador);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('content-type'))->toBe('application/pdf')
        ->and($response->headers->get('content-disposition'))
        ->toBe('attachment; filename="certificado-de-habilitacoes-0012026.pdf"');
    expect($response->getContent())->toBe('%PDF-1.7 conteúdo de teste');
});

it('does not allow printing a local certificate outside the tutela workflow', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Emissor',
        'sigla' => 'IE',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado sem tutela',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldNotReceive('gerarPdf');
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $this->actingAs($user, 'tenant')
        ->get(route('tenant.dashboard.solicitacoes-documentos.pdf', $solicitacao))
        ->assertNotFound();
});

it('shows a readable message when PDF generation fails', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Emissor',
        'sigla' => 'IE',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Declaração sem notas',
        'numero_processo' => '002/2026',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldReceive('gerarPdf')
        ->once()
        ->withArgs(fn (SolicitacaoDocumento $pedido): bool => $pedido->is($solicitacao))
        ->andThrow(ValidationException::withMessages([
            'documento' => 'Faltam dados académicos para gerar a declaração.',
        ]));
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $response = $this->actingAs($user, 'tenant')
        ->get(route('tenant.dashboard.solicitacoes-documentos.pdf', $solicitacao));

    $response->assertUnprocessable()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText('Faltam dados académicos para gerar a declaração.');
});

it('shows the student name instead of the request id when batch printing fails', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Emissor',
        'sigla' => 'IE',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Declaração sem notas',
        'aluno_nome_snapshot' => 'Maria Exemplo',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldReceive('gerarPdf')
        ->once()
        ->withArgs(fn (SolicitacaoDocumento $pedido): bool => $pedido->is($solicitacao))
        ->andThrow(ValidationException::withMessages([
            'documento' => 'Todas as notas finais devem estar lançadas antes de emitir o certificado.',
        ]));
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $response = $this->actingAs($user, 'tenant')
        ->get('/dashboard/solicitacoes-documentos/imprimir?ids%5B%5D='.$solicitacao->id);

    $response->assertUnprocessable()
        ->assertSeeText('Estudante "Maria Exemplo"')
        ->assertSeeText('Todas as notas finais devem estar lançadas antes de emitir o certificado.');
    expect($response->getContent())->not->toContain((string) $solicitacao->id);
});

it('emits a tutored certificate without requiring a manual registry number', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Tutor',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $role = Role::findOrCreate('Director', 'tenant');
    $role->givePermissionTo(Permission::findOrCreate('documentos.viewAny', 'tenant'));
    $user->assignRole($role);

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => null,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado tutelado',
        'status' => 'pendente',
        'estado_tutela' => 'solicitado',
        'tenant_origem_id' => 'colegio-origem',
        'solicitacao_origem_id' => (string) Str::uuid(),
    ]);

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldReceive('handle')
        ->once()
        ->with($solicitacao);
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $this->actingAs($user);

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/emitir')
        ->assertRedirect();
});

it('allows an institute to download an issued legacy internal declaration without an emitter id', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Interno',
        'sigla' => 'II',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => null,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Declaração interna sem notas',
        'numero_processo' => '003/2026',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldReceive('gerarPdf')
        ->once()
        ->withArgs(fn (SolicitacaoDocumento $pedido): bool => $pedido->is($solicitacao))
        ->andReturn('%PDF-1.7 declaração interna');
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $this->actingAs($user, 'tenant')
        ->get(route('tenant.dashboard.solicitacoes-documentos.pdf', $solicitacao))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('allows an institute to download an issued internal declaration with notes', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Declaração',
        'sigla' => 'ID',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_com_notas',
        'motivo' => 'Declaração interna com notas',
        'numero_processo' => '004/2026',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldReceive('gerarPdf')
        ->once()
        ->withArgs(fn (SolicitacaoDocumento $pedido): bool => $pedido->is($solicitacao))
        ->andReturn('%PDF-1.7 declaração com notas');
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $this->actingAs($user, 'tenant')
        ->get(route('tenant.dashboard.solicitacoes-documentos.pdf', $solicitacao))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->get('/dashboard/solicitacoes-documentos/emissao')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/emissao/index')
            ->where('solicitacoes.0.id', $solicitacao->id)
            ->where('solicitacoes.0.pode_imprimir', true)
            ->where('solicitacoes.0.pdf_url', route('tenant.dashboard.solicitacoes-documentos.pdf', $solicitacao))
        );
});

it('allows an institute to print and download an internally emitted certificate', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Certificado Interno',
        'sigla' => 'ICI',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado interno',
        'numero_processo' => '005/2026',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $this->actingAs($user, 'tenant')
        ->get('/dashboard/solicitacoes-documentos/emissao')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/emissao/index')
            ->where('solicitacoes.0.id', $solicitacao->id)
            ->where('solicitacoes.0.pode_imprimir', true)
            ->where('solicitacoes.0.pdf_url', route('tenant.dashboard.solicitacoes-documentos.pdf', $solicitacao))
        );
});

it('does not allow another institution to download an issued PDF', function () {
    $instituicaoEmissora = Instituicao::create([
        'nome' => 'Instituto Emissor',
        'sigla' => 'IE',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $outraInstituicao = Instituicao::create([
        'nome' => 'Outro Instituto',
        'sigla' => 'OI',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $outraInstituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicaoEmissora->id,
        'instituicao_tutora_id' => $instituicaoEmissora->id,
        'instituicao_emissora_id' => $instituicaoEmissora->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido protegido',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldNotReceive('gerarPdf');
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $this->actingAs($user);

    $this->get('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/pdf')
        ->assertNotFound();
});

it('allows a college to print a locally emitted declaration with notes', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Declarações',
        'sigla' => 'CD',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $colegio->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_com_notas',
        'motivo' => 'Declaração local com notas',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $this->actingAs($user, 'tenant')
        ->get('/dashboard/solicitacoes-documentos/colegio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/colegio/index')
            ->where('solicitacoes.0.id', $solicitacao->id)
            ->where('solicitacoes.0.tutela_externa', false)
            ->where('solicitacoes.0.pode_imprimir', true)
            ->where('solicitacoes.0.pdf_url', route('tenant.dashboard.solicitacoes-documentos.pdf', $solicitacao))
        );
});

it('colegio listing includes fields and flags', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colegio Teste',
        'sigla' => 'CT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $colegio->id]);
    $user->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'tipo_documento' => 'historico',
        'motivo' => 'Pedido do colégio',
        'status' => 'pendente',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/colegio');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/colegio/index')
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.responsavel_instituicao_id', $solicitacao->instituicaoResponsavelId())
        ->where('solicitacoes.0.can_decidir', false)
        ->where('solicitacoes.0.can_marcar_pago', false)
        ->where('solicitacoes.0.can_marcar_pronto', false)
        ->where('solicitacoes.0.estado_pagamento', 'pendente')
        ->etc()
    );
});

it('does not offer a second decision for an already approved paid declaration', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio de Origem',
        'sigla' => 'CO',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $colegio->id]);
    $user->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_com_notas',
        'motivo' => 'Declaração já aprovada e paga',
        'status' => 'aprovado',
        'estado_pagamento' => 'pago',
        'data_aprovacao' => now(),
    ]);

    $this->actingAs($user);

    $this->get(route('tenant.dashboard.solicitacoes-documentos.colegio.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('solicitacoes.0.fluxo_status', 'pago')
            ->where('solicitacoes.0.can_decidir', false)
        );

    $this->post('/dashboard/solicitacoes-documentos/'.$solicitacao->id.'/decidir', [
        'decisao' => 'aprovado',
    ])->assertUnprocessable();

    expect($solicitacao->fresh()->status)->toBe('aprovado')
        ->and($solicitacao->fresh()->data_aprovacao)->not->toBeNull();
});

it('treats legacy tutor deliveries as received by the college until student collection', function () {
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
    $anoLectivo = AnoLectivo::create([
        'ano_inicio' => 2025,
        'data_inicio' => '2025-09-01',
        'data_fim' => '2026-07-31',
    ]);

    $user = User::factory()->create(['instituicao_id' => $colegio->id]);
    $role = Role::findOrCreate('Secretaria', 'tenant');
    $role->givePermissionTo(Permission::findOrCreate('documentos.viewAny', 'tenant'));
    $user->assignRole($role);

    $pedidoEntregue = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado levantado no instituto',
        'status' => 'entregue',
        'estado_tutela' => 'entregue',
        'data_encaminhamento' => now()->subDays(2),
    ]);

    SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Declaração pendente',
        'status' => 'pendente',
        'created_at' => now()->subDay(),
    ]);

    $this->actingAs($user, 'tenant');
    $request = Request::create('/dashboard/solicitacoes-documentos/colegio');
    $request->headers->set('X-Inertia', 'true');
    $pageResponse = app(SolicitacaoDocumentoController::class)
        ->colegioIndex($request, app(CertificadosEmissaoService::class))
        ->toResponse($request);
    $page = json_decode($pageResponse->getContent(), true);
    $pedidoNoPayload = collect($page['props']['solicitacoes'])
        ->firstWhere('id', $pedidoEntregue->id);

    expect($page['component'])->toBe('tenant/solicitacoes-documentos/colegio/index')
        ->and($page['props']['solicitacoes'])->toHaveCount(2)
        ->and($page['props']['anos_lectivos'][0]['id'])->toBe($anoLectivo->id)
        ->and($page['props']['anos_lectivos'][0]['nome'])->toBe('2025/2026')
        ->and($pedidoNoPayload['ano_lectivo_id'])->toBe($anoLectivo->id)
        ->and($pedidoNoPayload['data_pedido'])->toBe($pedidoEntregue->created_at->toDateString())
        ->and($pedidoNoPayload['status'])->toBe('pendente')
        ->and($pedidoNoPayload['status_aluno'])->toBe('aguarda_pagamento')
        ->and($pedidoNoPayload['can_decidir'])->toBeTrue()
        ->and($pedidoNoPayload['can_aprovar'])->toBeFalse()
        ->and($pedidoNoPayload['fluxo_status'])->toBe('recebido_colegio')
        ->and($pedidoNoPayload['estado_tutela'])->toBe('recebido_colegio')
        ->and($page['props']['navegacao_documentos'][0]['active'])->toBeTrue();
    expect($pedidoNoPayload)->not->toHaveKey('pdf_url');

    $history = app(SolicitacaoDocumentoController::class)->history(
        Request::create('/dashboard/solicitacoes-documentos/history'),
    );
    $historico = $history->getData(true)['data'];

    expect($historico)->toHaveCount(2)
        ->and(array_column($historico, 'fluxo_status'))
        ->toContain('recebido_colegio')
        ->toContain('pendente');

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldNotReceive('gerarPdf');
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $this->get(route('tenant.dashboard.solicitacoes-documentos.pdf', $pedidoEntregue))
        ->assertNotFound();

    $pedidoLocal = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_emissora_id' => $colegio->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Documento emitido pelo colégio',
        'status' => 'pronto',
        'data_emissao' => now(),
    ]);

    $this->get(route('tenant.dashboard.solicitacoes-documentos.pdf', $pedidoLocal))
        ->assertNotFound();
});

it('filters institute history by the selected origin and includes lifted local requests', function () {
    $instituto = Instituicao::create([
        'nome' => 'Instituto Histórico',
        'sigla' => 'IH',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $colegio = Instituicao::create([
        'nome' => 'Colégio Histórico',
        'sigla' => 'CH',
        'tipo' => 'colegio',
        'status' => 1,
    ]);
    $tenantColegioId = (string) Str::uuid();
    $pedidoProprio = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Pedido interno levantado',
        'status' => 'entregue',
        'data_levantamento' => now(),
    ]);
    $pedidoProprioPendente = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Pedido interno pendente',
        'status' => 'pendente',
    ]);
    $pedidoColegio = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tenant_origem_id' => $tenantColegioId,
        'solicitacao_origem_id' => (string) Str::uuid(),
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido do colégio entregue',
        'status' => 'aprovado',
        'estado_tutela' => 'entregue',
        'data_encaminhamento' => now(),
    ]);
    $pedidoColegioPendente = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tenant_origem_id' => $tenantColegioId,
        'solicitacao_origem_id' => (string) Str::uuid(),
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido do colégio por emitir',
        'status' => 'pago',
        'estado_tutela' => 'solicitado',
        'data_encaminhamento' => now(),
    ]);
    SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tenant_origem_id' => (string) Str::uuid(),
        'solicitacao_origem_id' => (string) Str::uuid(),
        'tipo_documento' => 'certificado',
        'motivo' => 'Pedido de outro colégio',
        'status' => 'pago',
        'estado_tutela' => 'solicitado',
        'data_encaminhamento' => now(),
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituto->id]);
    $this->actingAs($user, 'tenant');
    $controller = app(SolicitacaoDocumentoController::class);

    $historicoProprio = $controller->history(Request::create(
        '/dashboard/solicitacoes-documentos/history',
        'GET',
        ['origem' => 'proprio'],
    ));
    $historicoColegio = $controller->history(Request::create(
        '/dashboard/solicitacoes-documentos/history',
        'GET',
        ['origem' => $tenantColegioId],
    ));

    $idsProprios = array_column($historicoProprio->getData(true)['data'], 'id');
    $idsColegio = array_column($historicoColegio->getData(true)['data'], 'id');

    expect($idsProprios)
        ->toHaveCount(2)
        ->toContain($pedidoProprio->id)
        ->toContain($pedidoProprioPendente->id);
    expect($idsColegio)
        ->toHaveCount(2)
        ->toContain($pedidoColegio->id)
        ->toContain($pedidoColegioPendente->id);
});

it('emissao listing exposes actions according to the request state', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Emissor Teste',
        'sigla' => 'ET',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Para emissão',
        'status' => 'pago',
        'estado_pagamento' => 'pago',
        'data_aprovacao' => now(),
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/emissao');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/emissao/index')
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.responsavel_instituicao_id', $solicitacao->instituicaoResponsavelId())
        ->where('solicitacoes.0.can_decidir', false)
        ->where('solicitacoes.0.can_marcar_pago', false)
        ->where('solicitacoes.0.can_marcar_pronto', true)
        ->where('solicitacoes.0.estado_pagamento', 'pago')
        ->etc()
    );
});

it('emissao index excludes approved requests that are not yet paid', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Emissor Teste 2',
        'sigla' => 'ET2',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Aprovada sem pagamento',
        'status' => 'aprovado',
        'estado_pagamento' => 'pendente',
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'historico',
        'motivo' => 'Paga e pronta para emitir',
        'status' => 'pago',
        'estado_pagamento' => 'pago',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/emissao');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/emissao/index')
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.status', 'pago')
    );
});

it('includes local institute requests awaiting decision or payment in the emission list', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Pedidos',
        'sigla' => 'IPD',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $director = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $alunoUser = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $alunoUser->assignRole(Role::findOrCreate('Aluno', 'tenant'));
    $aluno = createCompleteSolicitacaoDocumentoTestAluno($alunoUser);

    $pedidoAguardaDecisao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Pedido local pendente',
        'status' => 'pendente',
        'created_at' => now()->subMinute(),
    ]);

    $pedidoAguardaPagamento = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_com_notas',
        'motivo' => 'Pedido local aprovado',
        'status' => 'aprovado',
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pendente',
    ]);

    $this->actingAs($director);

    $this->get('/dashboard/solicitacoes-documentos/emissao')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/solicitacoes-documentos/emissao/index')
            ->has('solicitacoes', 2)
            ->where('solicitacoes.0.id', $pedidoAguardaDecisao->id)
            ->where('solicitacoes.0.origem', 'Instituto Pedidos')
            ->where('solicitacoes.0.can_decidir', true)
            ->where('solicitacoes.0.pendencia', null)
            ->where('solicitacoes.1.id', $pedidoAguardaPagamento->id)
            ->where('solicitacoes.1.aluno_id', $aluno->id)
            ->where('solicitacoes.1.pagamento_pendente', true)
            ->where('solicitacoes.1.can_decidir', false)
            ->etc()
        );
});

it('keeps delivered mirrored certificates in the emission list with their final state', function () {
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

    $user = User::factory()->create(['instituicao_id' => $instituto->id]);
    $role = Role::findOrCreate('Director', 'tenant');
    $role->givePermissionTo(Permission::findOrCreate('documentos.viewAny', 'tenant'));
    $user->assignRole($role);

    $shared = CursoTuteladoShared::create([
        'tenant_tutor_id' => 'instituto-tutor',
        'tenant_tutelado_id' => 'colegio-origem',
        'curso_tutelado_tutelado_id' => (string) Str::uuid(),
        'curso_id' => (string) Str::uuid(),
        'curso_nome' => 'Curso tutelado de Informática',
        'duracao_anos' => 3,
        'status' => 'activo',
    ]);

    $pedido = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tenant_tutor_id' => 'instituto-tutor',
        'tenant_origem_id' => 'colegio-origem',
        'solicitacao_origem_id' => (string) Str::uuid(),
        'curso_tutelado_shared_id' => $shared->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado levantado',
        'status' => 'entregue',
        'estado_tutela' => 'entregue',
        'data_emissao' => now()->subDay(),
        'data_levantamento' => now(),
    ]);

    $this->actingAs($user, 'tenant');
    $request = Request::create('/dashboard/solicitacoes-documentos/emissao');
    $request->headers->set('X-Inertia', 'true');
    $response = app(SolicitacaoDocumentoController::class)
        ->emissaoIndex()
        ->toResponse($request);
    $page = json_decode($response->getContent(), true);

    expect($page['component'])->toBe('tenant/solicitacoes-documentos/emissao/index')
        ->and($page['props']['solicitacoes'])->toHaveCount(1)
        ->and($page['props']['solicitacoes'][0]['id'])->toBe($pedido->id)
        ->and($page['props']['solicitacoes'][0]['status'])->toBe('entregue')
        ->and($page['props']['solicitacoes'][0]['estado_tutela'])->toBe('entregue')
        ->and($page['props']['solicitacoes'][0]['fluxo_status'])->toBe('entregue')
        ->and($page['props']['solicitacoes'][0]['curso_tutelado_shared_id'])->toBe($shared->id)
        ->and($page['props']['solicitacoes'][0]['curso_nome'])->toBe($shared->curso_nome);
});

it('provides local tutelado courses for the institute filter before any request exists', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Cursos',
        'sigla' => 'IC',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $curso = Curso::create([
        'nome' => 'Curso Tutelado Local',
        'duracao_anos' => 3,
        'status' => 1,
    ]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicao->id,
        'duracao_anos' => 3,
    ]);
    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_tutela' => 'propria',
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $role = Role::findOrCreate('Director', 'tenant');
    $role->givePermissionTo(Permission::findOrCreate('documentos.viewAny', 'tenant'));
    $user->assignRole($role);
    $this->actingAs($user, 'tenant');

    $request = Request::create('/dashboard/solicitacoes-documentos/emissao');
    $request->headers->set('X-Inertia', 'true');
    $response = app(SolicitacaoDocumentoController::class)
        ->emissaoIndex()
        ->toResponse($request);
    $page = json_decode($response->getContent(), true);

    expect($page['props']['solicitacoes'])->toBeEmpty()
        ->and($page['props']['cursos_instituicao_filtro'])->toContain([
            'id' => $cursoTutelado->id,
            'nome' => $curso->nome,
        ]);
});

it('resolves the tutelado course for legacy institute requests without the course link', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Levantamento',
        'sigla' => 'IL',
        'tipo' => 'instituto',
        'status' => 1,
    ]);
    $curso = Curso::create([
        'nome' => 'Curso de Informática',
        'duracao_anos' => 3,
        'status' => 1,
    ]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicao->id,
        'duracao_anos' => 3,
    ]);
    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_tutela' => 'propria',
    ]);
    $pedido = SolicitacaoDocumento::create([
        'curso_id' => $curso->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Pedido interno já levantado',
        'status' => 'entregue',
        'data_levantamento' => now(),
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $role = Role::findOrCreate('Director', 'tenant');
    $role->givePermissionTo(Permission::findOrCreate('documentos.viewAny', 'tenant'));
    $user->assignRole($role);
    $this->actingAs($user, 'tenant');

    $request = Request::create('/dashboard/solicitacoes-documentos/emissao');
    $request->headers->set('X-Inertia', 'true');
    $response = app(SolicitacaoDocumentoController::class)
        ->emissaoIndex()
        ->toResponse($request);
    $page = json_decode($response->getContent(), true);

    expect($page['props']['solicitacoes'])->toHaveCount(1)
        ->and($page['props']['solicitacoes'][0]['id'])->toBe($pedido->id)
        ->and($page['props']['solicitacoes'][0]['curso_tutelado_id'])->toBe($cursoTutelado->id)
        ->and($page['props']['solicitacoes'][0]['curso_nome'])->toBe($curso->nome)
        ->and($page['props']['solicitacoes'][0]['fluxo_status'])->toBe('entregue');
});

it('tutela listing includes tuteladas and keeps local requests in emission', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituto Teste',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    // local
    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Local',
        'status' => 'pendente',
    ]);

    // tutelada (approved internally at colegio)
    $colegio = Instituicao::create([
        'nome' => 'Colégio Teste',
        'sigla' => 'CT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Tutelada',
        'status' => 'pendente',
        'data_encaminhamento' => now(),
        'data_aprovacao' => now(),
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/tutela');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/tutela/index')
        ->has('solicitacoes_tuteladas', 1)
        ->etc()
    );
});

it('allows deleting a delivered request only after delivery is recorded', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Inst Delete',
        'sigla' => 'ID',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Aluno', 'tenant'));

    $aluno = createCompleteSolicitacaoDocumentoTestAluno($user);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Delete teste',
        'status' => 'entregue',
        'data_levantamento' => now(),
    ]);

    $this->actingAs($user);

    $response = $this->delete('/dashboard/solicitacoes-documentos/'.$solicitacao->id);

    $response->assertRedirect();
    $this->assertDatabaseMissing('solicitacoes_documentos', ['id' => $solicitacao->id]);

    $listResponse = $this->get('/dashboard/solicitacoes-documentos');
    $listResponse->assertOk();
});

// Scenario tests
it('pendente request shows no payment/ready action flags', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Inst Pendente',
        'sigla' => 'IP',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Director', 'tenant'));

    $solicitacaoPendente = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Pendente teste',
        'status' => 'pendente',
    ]);

    $outraInstituicao = Instituicao::create([
        'nome' => 'Outra instituição',
        'sigla' => 'OI',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $outraInstituicao->id,
        'instituicao_tutora_id' => $outraInstituicao->id,
        'instituicao_emissora_id' => $outraInstituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Pedido pendente de outra instituição',
        'status' => 'pendente',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/emissao');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/emissao/index')
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.id', $solicitacaoPendente->id)
        ->where('solicitacoes.0.aluno_id', null)
        ->where('solicitacoes.0.can_decidir', true)
        ->where('solicitacoes.0.can_marcar_pago', false)
        ->where('solicitacoes.0.can_marcar_pronto', false)
        ->etc()
    );
});

it('pending request where current institute user is responsible can be paid before approval', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Inst Resp',
        'sigla' => 'IR',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $user->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Pendente - responsável',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/emissao');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/emissao/index')
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.id', $solicitacao->id)
        ->where('solicitacoes.0.can_marcar_pago', true)
        ->etc()
    );
});

it('aprovado request where current user is NOT responsible -> can_marcar_pago false', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Inst Resp 2',
        'sigla' => 'IR2',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $other = Instituicao::create([
        'nome' => 'Outra Inst',
        'sigla' => 'OI',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => null,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao_sem_notas',
        'motivo' => 'Aprovado - outro',
        'status' => 'aprovado',
        'estado_pagamento' => 'pendente',
    ]);

    $user = User::factory()->create(['instituicao_id' => $other->id]);
    $user->assignRole(Role::findOrCreate('Secretaria', 'tenant'));

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos/emissao');

    $response->assertOk();
    // The emissao list is scoped to instituicao_emissora_id == user instituicao, so this user will see none
    // Instead assert that when the responsible is not this user, the flag would be false if present.
    // Create a call directly to index (aluno) to fetch the solicitacao via a dummy aluno and assert can_marcar_pago false.

    $dummyUser = User::factory()->create(['instituicao_id' => $other->id]);
    $dummyUser->assignRole(Role::findOrCreate('Aluno', 'tenant'));
    $aluno = createCompleteSolicitacaoDocumentoTestAluno($dummyUser);
    // Attach the same solicitacao to this aluno for retrieval via aluno index
    $solicitacao->aluno_id = $aluno->id;
    $solicitacao->save();

    $this->actingAs($dummyUser);
    $response = $this->get('/dashboard/solicitacoes-documentos');
    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/aluno/index')
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.id', $solicitacao->id)
        ->where('solicitacoes.0.can_marcar_pago', false)
        ->etc()
    );
});

it('certificado originated from colegio resolves responsibility to instituto', function () {
    $colegio = Instituicao::create([
        'nome' => 'Colégio Cert',
        'sigla' => 'CC',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $instituto = Instituicao::create([
        'nome' => 'Instituto Cert',
        'sigla' => 'IC',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $user = User::factory()->create(['instituicao_id' => $instituto->id]);
    $user->assignRole(Role::findOrCreate('Aluno', 'tenant'));

    $aluno = createCompleteSolicitacaoDocumentoTestAluno($user);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado teste',
        'status' => 'pendente',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/aluno/index')
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.responsavel_instituicao_id', $instituto->id)
        ->etc()
    );
});
