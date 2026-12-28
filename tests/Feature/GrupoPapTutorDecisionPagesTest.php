<?php

use App\Models\Tenant\Classe;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\Professor;
use App\Models\Tenant\TemaPapRevisao;
use App\Models\Tenant\Turma;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Aprovacao\DecisaoTemaCoordenacaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

uses(RefreshDatabase::class);

function createGrupoPapTutorDecisionContext(): array
{
    $instituicao = Instituicao::create([
        'nome' => 'Instituição Teste',
        'sigla' => 'IT',
        'tipo' => 'colegio',
        'email' => 'teste@escola.test',
        'telefone' => '+244 999 999 999',
        'provincia' => 'Luanda',
        'endereco' => 'Rua Teste',
        'status' => 1,
        'descricao' => 'Instituição de teste',
    ]);

    $curso = Curso::create([
        'nome' => 'Curso Teste',
        'descricao' => 'Curso de teste',
        'duracao_anos' => 1,
        'status' => 1,
    ]);

    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicao->id,
        'duracao_anos' => 1,
    ]);

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicao->id,
    ]);

    $classe = Classe::create([
        'nome' => '10A',
        'ordem' => 1,
    ]);

    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
    ]);

    $turno = Turno::create(['nome' => 'Manhã']);

    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);

    $turma = Turma::create([
        'nome' => 'Turma 1',
        'max_alunos' => 30,
        'curso_classe_turno_id' => $cursoClasseTurno->id,
    ]);

    $tutor = User::factory()->create(['instituicao_id' => $instituicao->id]);
    $professor = Professor::create(['user_id' => $tutor->id]);

    $grupoPap = GrupoPap::create([
        'turma_id' => $turma->id,
        'professor_tutor_id' => $professor->id,
        'nome_grupo' => 'Grupo PAP',
        'tema_grupo' => 'Tema de teste',
        'estudo_caso' => 'Estudo de caso de teste',
        'problema' => 'Problema de teste',
        'objectivo_geral' => 'Objectivo geral de teste',
        'objectivos_especificos' => 'Objectivos específicos de teste',
        'status_aprovacao' => GrupoPap::APROVACAO_SUBMETIDO,
    ]);

    return compact(
        'instituicao',
        'cursoTutelado',
        'cursoClasse',
        'cursoClasseTurno',
        'turma',
        'grupoPap',
        'tutor',
    );
}

dataset('tutor decision forms', [
    'sending theme to coordination' => [
        'tenant.dashboard.grupo-pap-aprovacao.aprovar-tutor.form',
        'tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/tutor/enviar-para-coordenacao',
    ],
    'requesting theme improvement' => [
        'tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria-tutor.form',
        'tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/tutor/solicitar-melhoria',
    ],
]);

it('renders the dedicated tutor decision page with the group and route context', function (
    string $formRoute,
    string $component,
) {
    $context = createGrupoPapTutorDecisionContext();
    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $response = $this->actingAs($context['tutor'], 'tenant')
        ->get(route($formRoute, $params));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('grupoPap.nome_grupo', 'Grupo PAP')
            ->where('grupoPap.tema_grupo', 'Tema de teste')
            ->where('grupoPap.estudo_caso', 'Estudo de caso de teste')
            ->where('turma.nome', 'Turma 1')
            ->where('routeContext', 'instituicao')
            ->where('routeParams', $params)
        );
})->with('tutor decision forms');

it('denies users who are not the tutor access to the tutor decision forms', function (
    string $formRoute,
) {
    $context = createGrupoPapTutorDecisionContext();
    $user = User::factory()->create(['instituicao_id' => $context['instituicao']->id]);
    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $this->actingAs($user, 'tenant')
        ->get(route($formRoute, $params))
        ->assertForbidden();
})->with([
    'coordination form' => ['tenant.dashboard.grupo-pap-aprovacao.aprovar-tutor.form'],
    'improvement form' => ['tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria-tutor.form'],
]);

it('redirects the tutor to the theme page after submitting it to the coordination', function () {
    $context = createGrupoPapTutorDecisionContext();
    Notification::fake();
    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $this->actingAs($context['tutor'], 'tenant')
        ->post(route('tenant.dashboard.grupo-pap-aprovacao.aprovar-tutor', $params))
        ->assertRedirect(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertSessionHas('toast', [
            'type' => 'success',
            'message' => 'Tema enviado para a coordenação.',
        ]);

    expect($context['grupoPap']->fresh()->status_aprovacao)
        ->toBe(GrupoPap::APROVACAO_PENDENTE);
});

it('redirects an authorized coordinator to the theme page to enter corrections in its sections', function () {
    $context = createGrupoPapTutorDecisionContext();
    $context['grupoPap']->update(['status_aprovacao' => GrupoPap::APROVACAO_PENDENTE]);
    $context['tutor']->givePermissionTo('grupopap.solicitarMelhoria');
    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $response = $this->actingAs($context['tutor'], 'tenant')
        ->get(route(
            'tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria-coordenacao.form',
            $params,
        ));

    $response->assertRedirect(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']));
});

it('renders the theme correction page with all institution show route parameters', function () {
    $context = createGrupoPapTutorDecisionContext();
    $context['tutor']->givePermissionTo('grupopap.update');

    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $this->withoutMiddleware([
        PreventAccessFromCentralDomains::class,
        InitializeTenancyByDomain::class,
    ])
        ->actingAs($context['tutor'], 'tenant')
        ->get(route('tenant.dashboard.grupo-pap-aprovacao.editar', $context['grupoPap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/edit')
            ->where('routeContext', 'instituicao')
            ->where('routeParams', $params)
        );
});

it('submits coordination corrections without a separate recommendation field', function () {
    $context = createGrupoPapTutorDecisionContext();
    $context['grupoPap']->update(['status_aprovacao' => GrupoPap::APROVACAO_PENDENTE]);
    $context['tutor']->givePermissionTo('grupopap.solicitarMelhoria');

    $service = Mockery::mock(DecisaoTemaCoordenacaoService::class);
    $service->shouldReceive('solicitarMelhoria')
        ->once()
        ->with(
            $context['grupoPap'],
            $context['tutor'],
            null,
            null,
            [
                'tema_grupo' => 'Rever a delimitação do tema proposto.',
                'estudo_caso' => '',
                'problema' => '',
                'objectivo_geral' => '',
                'objectivos_especificos' => '',
            ],
        )
        ->andReturnTrue();
    $this->app->instance(DecisaoTemaCoordenacaoService::class, $service);

    $this->withoutMiddleware([
        PreventAccessFromCentralDomains::class,
        InitializeTenancyByDomain::class,
    ])
        ->actingAs($context['tutor'], 'tenant')
        ->post(route('tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria', $context['grupoPap']), [
            'correcoes' => [
                'tema_grupo' => 'Rever a delimitação do tema proposto.',
                'estudo_caso' => '',
                'problema' => '',
                'objectivo_geral' => '',
                'objectivos_especificos' => '',
            ],
        ])
        ->assertRedirect(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertSessionHas('toast', [
            'type' => 'warning',
            'message' => 'Correções solicitadas aos alunos.',
        ]);
});

it('redirects a rejected coordination improvement request to the theme page with errors', function () {
    $context = createGrupoPapTutorDecisionContext();
    $context['grupoPap']->update(['status_aprovacao' => GrupoPap::APROVACAO_PENDENTE]);
    $context['tutor']->givePermissionTo('grupopap.solicitarMelhoria');

    $service = Mockery::mock(DecisaoTemaCoordenacaoService::class);
    $service->shouldReceive('solicitarMelhoria')
        ->once()
        ->andReturnFalse();
    $this->app->instance(DecisaoTemaCoordenacaoService::class, $service);

    $this->withoutMiddleware([
        PreventAccessFromCentralDomains::class,
        InitializeTenancyByDomain::class,
    ])
        ->actingAs($context['tutor'], 'tenant')
        ->post(route('tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria', $context['grupoPap']), [
            'recomendacao' => 'Rever a delimitação do tema proposto.',
            'correcoes' => [
                'tema_grupo' => 'Rever a delimitação do tema proposto.',
                'estudo_caso' => '',
                'problema' => '',
                'objectivo_geral' => '',
                'objectivos_especificos' => '',
            ],
        ])
        ->assertRedirect(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertSessionHasErrors([
            'grupo' => 'Não é possível solicitar melhoria neste momento.',
        ]);
});

it('requires at least one field correction when the coordination submits', function () {
    $context = createGrupoPapTutorDecisionContext();
    $context['grupoPap']->update(['status_aprovacao' => GrupoPap::APROVACAO_PENDENTE]);
    $context['tutor']->givePermissionTo('grupopap.solicitarMelhoria');

    $this->actingAs($context['tutor'], 'tenant')
        ->post(route('tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria', $context['grupoPap']), [
            'correcoes' => [
                'tema_grupo' => '',
                'estudo_caso' => '',
                'problema' => '',
                'objectivo_geral' => '',
                'objectivos_especificos' => '',
            ],
        ])
        ->assertSessionHasErrors([
            'correcoes' => 'Indique pelo menos uma correção numa secção do tema.',
        ]);

    $this->assertDatabaseCount('revisoes_tema_pap', 0);
});

it('shows role-specific correction rounds and preserves all rounds in history', function () {
    $context = createGrupoPapTutorDecisionContext();
    $context['tutor']->givePermissionTo('grupopap.update');
    Notification::fake();
    $alunoUser = User::factory()->create([
        'instituicao_id' => $context['instituicao']->id,
    ]);
    $alunoUser->assignRole(Role::findOrCreate('Aluno', 'tenant'));
    $alunoUser->givePermissionTo('grupopap.corrigirTema');
    $aluno = $alunoUser->aluno()->create([
        'inscricao_id' => null,
        'instituicao_id' => $context['instituicao']->id,
        'matricula' => '00001',
        'numero_processo' => '00001',
        'situacao' => 'activo',
    ]);
    $context['grupoPap']->alunos()->attach($aluno->id);

    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];
    $dadosCorrecao = [
        'correcoes' => [
            'tema_grupo' => 'Delimite melhor o tema e indique a população.',
            'estudo_caso' => '',
            'problema' => 'Explicite a situação que origina o problema.',
            'objectivo_geral' => '',
            'objectivos_especificos' => '',
        ],
    ];

    $this->actingAs($context['tutor'], 'tenant')
        ->post(route(
            'tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria-tutor',
            $params,
        ), $dadosCorrecao)
        ->assertRedirect(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']));

    $revisaoInicial = TemaPapRevisao::query()
        ->where('grupo_pap_id', $context['grupoPap']->id)
        ->firstOrFail();

    expect($revisaoInicial->numero)->toBe(1)
        ->and($revisaoInicial->estado)->toBe(TemaPapRevisao::ESTADO_AGUARDA_CORRECAO);

    $this->assertDatabaseHas('correcoes_tema_pap', [
        'revisao_tema_pap_id' => $revisaoInicial->id,
        'campo' => 'tema_grupo',
        'comentario' => $dadosCorrecao['correcoes']['tema_grupo'],
    ]);
    $this->assertDatabaseHas('correcoes_tema_pap', [
        'revisao_tema_pap_id' => $revisaoInicial->id,
        'campo' => 'problema',
        'comentario' => $dadosCorrecao['correcoes']['problema'],
    ]);
    $this->assertDatabaseHas('historico_aprovacao_pap', [
        'grupo_pap_id' => $context['grupoPap']->id,
        'estudo_caso' => 'Estudo de caso de teste',
    ]);

    $this->actingAs($context['tutor'], 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('correcoesTema', 1)
            ->where('correcoesTema.0.numero', 1)
            ->where(
                'correcoesTema.0.correcoes.0.comentario',
                $dadosCorrecao['correcoes']['tema_grupo'],
            )
        );

    $this->actingAs($alunoUser, 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('correcoesTema', 1)
            ->where('correcoesTema.0.numero', 1)
            ->where(
                'correcoesTema.0.correcoes.0.comentario',
                $dadosCorrecao['correcoes']['tema_grupo'],
            )
        );

    $this->actingAs($alunoUser, 'tenant')
        ->post(route(
            'tenant.dashboard.grupo-pap-aprovacao.reenviar',
            $context['grupoPap'],
        ), [
            'tema_grupo' => 'Tema reenviado para nova avaliação',
            'estudo_caso' => 'Estudo de caso actualizado pelos alunos.',
            'problema' => 'Problema reenviado para nova avaliação',
            'objectivo_geral' => 'Objectivo geral reenviado para nova avaliação',
            'objectivos_especificos' => 'Objectivos específicos reenviados para avaliação',
        ])->assertRedirect();

    $revisaoInicial->refresh();
    expect($context['grupoPap']->fresh()->estudo_caso)
        ->toBe('Estudo de caso actualizado pelos alunos.');

    expect($revisaoInicial->estado)->toBe(TemaPapRevisao::ESTADO_AGUARDA_VALIDACAO)
        ->and($revisaoInicial->respondido_em)->not->toBeNull();

    $this->actingAs($alunoUser, 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('correcoesTema', [])
        );

    $this->actingAs($context['tutor'], 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('correcoesTema', [])
        );

    $this->actingAs($context['tutor'], 'tenant')
        ->post(route(
            'tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria-tutor',
            $params,
        ), [
            'correcoes' => [
                'tema_grupo' => 'Indique também o contexto geográfico do tema.',
                'estudo_caso' => '',
                'problema' => '',
                'objectivo_geral' => '',
                'objectivos_especificos' => '',
            ],
        ])->assertRedirect();

    $revisaoInicial->refresh();
    $segundaRevisao = TemaPapRevisao::query()
        ->where('grupo_pap_id', $context['grupoPap']->id)
        ->where('numero', 2)
        ->firstOrFail();

    expect($revisaoInicial->estado)->toBe(TemaPapRevisao::ESTADO_SUBSTITUIDA)
        ->and($segundaRevisao->estado)->toBe(TemaPapRevisao::ESTADO_AGUARDA_CORRECAO);

    $this->actingAs($context['tutor'], 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('correcoesTema', 1)
            ->where('correcoesTema.0.numero', 2)
            ->where(
                'correcoesTema.0.correcoes.0.comentario',
                'Indique também o contexto geográfico do tema.',
            )
        );

    $this->actingAs($alunoUser, 'tenant')
        ->get(route('tenant.dashboard.pap.grupos.tema', $context['grupoPap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('correcoesTema', 1)
            ->where('correcoesTema.0.numero', 2)
            ->where(
                'correcoesTema.0.correcoes.0.comentario',
                'Indique também o contexto geográfico do tema.',
            )
        );

    $this->get(route('tenant.dashboard.pap.grupos.historico', $context['grupoPap']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('correcoesTemaHistorico', 2)
            ->where('correcoesTemaHistorico.0.numero', 1)
            ->where(
                'correcoesTemaHistorico.0.correcoes.0.comentario',
                $dadosCorrecao['correcoes']['tema_grupo'],
            )
            ->where('correcoesTemaHistorico.1.numero', 2)
            ->where(
                'correcoesTemaHistorico.1.correcoes.0.comentario',
                'Indique também o contexto geográfico do tema.',
            )
        );
});

it('requires at least one non-empty field correction', function () {
    $context = createGrupoPapTutorDecisionContext();
    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $this->actingAs($context['tutor'], 'tenant')
        ->post(route(
            'tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria-tutor',
            $params,
        ), [
            'correcoes' => [
                'tema_grupo' => ' ',
                'estudo_caso' => '',
                'problema' => '',
                'objectivo_geral' => '',
                'objectivos_especificos' => '',
            ],
        ])
        ->assertSessionHasErrors([
            'correcoes' => 'Indique pelo menos uma correção numa secção do tema.',
        ]);

    $this->assertDatabaseCount('revisoes_tema_pap', 0);
    expect($context['grupoPap']->fresh()->status_aprovacao)
        ->toBe(GrupoPap::APROVACAO_SUBMETIDO);
});

it('rejects tutor corrections for fields outside the theme sections', function () {
    $context = createGrupoPapTutorDecisionContext();
    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $this->actingAs($context['tutor'], 'tenant')
        ->post(route(
            'tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria-tutor',
            $params,
        ), [
            'correcoes' => [
                'tema_grupo' => 'Delimite melhor o tema apresentado.',
                'campo_invalido' => 'Este campo não pertence ao tema.',
            ],
        ])
        ->assertSessionHasErrors('correcoes');

    $this->assertDatabaseCount('revisoes_tema_pap', 0);
});

it('forbids users other than the tutor from submitting field corrections', function () {
    $context = createGrupoPapTutorDecisionContext();
    $otherUser = User::factory()->create(['instituicao_id' => $context['instituicao']->id]);
    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $this->actingAs($otherUser, 'tenant')
        ->post(route(
            'tenant.dashboard.grupo-pap-aprovacao.solicitar-melhoria-tutor',
            $params,
        ), [
            'correcoes' => [
                'tema_grupo' => 'Delimite melhor o tema apresentado.',
            ],
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('revisoes_tema_pap', 0);
});

dataset('coordination decision forms', [
    'approve theme' => [
        'tenant.dashboard.grupo-pap-aprovacao.aprovar-coordenacao.form',
        'tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/coordenacao/aprovar',
        'grupopap.aprovar',
    ],
    'reject theme' => [
        'tenant.dashboard.grupo-pap-aprovacao.reprovar-coordenacao.form',
        'tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/coordenacao/reprovar',
        'grupopap.reprovar',
    ],
]);

it('renders dedicated coordination decision pages with the correct proposal and route context', function (
    string $formRoute,
    string $component,
    string $permission,
) {
    $context = createGrupoPapTutorDecisionContext();
    $context['tutor']->givePermissionTo($permission);
    $params = [
        'instituicao' => $context['instituicao']->id,
        'cursoTutelado' => $context['cursoTutelado']->id,
        'cursoClasse' => $context['cursoClasse']->id,
        'cursoClasseTurno' => $context['cursoClasseTurno']->id,
        'turma' => $context['turma']->id,
        'grupoPap' => $context['grupoPap']->id,
    ];

    $response = $this->actingAs($context['tutor'], 'tenant')
        ->get(route($formRoute, $params));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('grupoPap.tema_grupo', 'Tema de teste')
            ->where('grupoPap.estudo_caso', 'Estudo de caso de teste')
            ->where('grupoPap.problema', 'Problema de teste')
            ->where('grupoPap.objectivo_geral', 'Objectivo geral de teste')
            ->where('grupoPap.objectivos_especificos', 'Objectivos específicos de teste')
            ->where('routeContext', 'instituicao')
            ->where('routeParams', $params)
        );
})->with('coordination decision forms');
