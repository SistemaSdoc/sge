<?php

use App\Actions\Tenant\SolicitacaoDocumento\EmitirSolicitacaoDocumento;
use App\Http\Controllers\Tenant\SolicitacaoDocumentoController;
use App\Models\Central\Curso;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(fn () => prepareSolicitacaoDocumentoTestTenant($this));

afterEach(fn () => cleanupSolicitacaoDocumentoTestTenant($this));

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

    $aluno = Aluno::create([
        'user_id' => $user->id,
        'situacao' => 'activo',
    ]);

    SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao',
        'motivo' => 'Teste payload',
        'status' => 'pendente',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component('tenant/solicitacoes-documentos/aluno/index')
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.status', 'pendente')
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
    $aluno = Aluno::create([
        'user_id' => $user->id,
        'situacao' => 'activo',
    ]);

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
        'estado_tutela' => 'emitido',
        'numero_registro_tutora' => 'REG/2026/001',
        'motivo_devolucao_tutela' => 'Informação interna',
    ]);

    $this->actingAs($user);

    $response = $this->get('/dashboard/solicitacoes-documentos');

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->where('solicitacoes.0.fluxo_status', 'em_preparacao')
        ->where('solicitacoes.0.estado_pagamento', 'pago')
        ->missing('solicitacoes.0.estado_tutela')
        ->missing('solicitacoes.0.motivo_devolucao_tutela')
        ->missing('solicitacoes.0.numero_registro_tutora')
        ->missing('solicitacoes.0.tutela_externa')
        ->etc()
    );
});

it('allows authorized issuer staff to download a generated PDF without storing it in the application', function () {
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
        'motivo' => 'Impressão autorizada',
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
        'instituicao_origem_id' => (string) Str::uuid(),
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

it('shows delivered requests in the college list and all requests in its history drawer', function () {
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
    $role = Role::findOrCreate('Secretaria', 'tenant');
    $role->givePermissionTo(Permission::findOrCreate('documentos.viewAny', 'tenant'));
    $user->assignRole($role);

    $pedidoEntregue = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Certificado levantado no instituto',
        'status' => 'aprovado',
        'estado_tutela' => 'entregue',
        'data_encaminhamento' => now()->subDays(2),
    ]);

    SolicitacaoDocumento::create([
        'instituicao_origem_id' => $colegio->id,
        'instituicao_tutora_id' => $colegio->id,
        'tipo_documento' => 'declaracao',
        'motivo' => 'Declaração pendente',
        'status' => 'pendente',
        'created_at' => now()->subDay(),
    ]);

    $this->actingAs($user, 'tenant');
    $request = Request::create('/dashboard/solicitacoes-documentos/colegio');
    $request->headers->set('X-Inertia', 'true');
    $pageResponse = app(SolicitacaoDocumentoController::class)
        ->colegioIndex()
        ->toResponse($request);
    $page = json_decode($pageResponse->getContent(), true);

    expect($page['component'])->toBe('tenant/solicitacoes-documentos/colegio/index')
        ->and($page['props']['solicitacoes'])->toHaveCount(2)
        ->and($page['props']['solicitacoes'][0]['id'])->toBe($pedidoEntregue->id)
        ->and($page['props']['solicitacoes'][0]['fluxo_status'])->toBe('entregue')
        ->and($page['props']['solicitacoes'][0]['pdf_url'])
        ->toBe(route('tenant.dashboard.solicitacoes-documentos.pdf', $pedidoEntregue))
        ->and($page['props']['navegacao_documentos'][0]['active'])->toBeTrue();

    $history = app(SolicitacaoDocumentoController::class)->history(
        Request::create('/dashboard/solicitacoes-documentos/history'),
    );
    $historico = $history->getData(true)['data'];

    expect($historico)->toHaveCount(2)
        ->and(array_column($historico, 'fluxo_status'))
        ->toContain('entregue')
        ->toContain('pendente');

    $gerador = Mockery::mock(EmitirSolicitacaoDocumento::class);
    $gerador->shouldReceive('gerarPdf')
        ->once()
        ->withArgs(fn (SolicitacaoDocumento $pedido): bool => $pedido->is($pedidoEntregue))
        ->andReturn('%PDF-1.7 conteúdo de teste');
    $this->app->instance(EmitirSolicitacaoDocumento::class, $gerador);

    $response = app(SolicitacaoDocumentoController::class)
        ->pdfEmitido($pedidoEntregue, $gerador);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('content-type'))->toBe('application/pdf')
        ->and($response->getContent())->toBe('%PDF-1.7 conteúdo de teste');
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
        'tipo_documento' => 'declaracao',
        'motivo' => 'Pedido interno levantado',
        'status' => 'entregue',
        'data_levantamento' => now(),
    ]);
    $pedidoProprioPendente = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituto->id,
        'instituicao_emissora_id' => $instituto->id,
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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
    $aluno = Aluno::create([
        'user_id' => $alunoUser->id,
        'situacao' => 'activo',
    ]);

    $pedidoAguardaDecisao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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

    $aluno = Aluno::create([
        'user_id' => $user->id,
        'situacao' => 'activo',
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'aluno_id' => $aluno->id,
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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
        'tipo_documento' => 'declaracao',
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

it('aprovado request where current user is responsible -> can_marcar_pago true', function () {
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
        'tipo_documento' => 'declaracao',
        'motivo' => 'Aprovado - responsável',
        'status' => 'aprovado',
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
        'tipo_documento' => 'declaracao',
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
    $aluno = Aluno::create(['user_id' => $dummyUser->id, 'situacao' => 'activo']);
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

    $aluno = Aluno::create(['user_id' => $user->id, 'situacao' => 'activo']);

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
