<?php

use App\Http\Controllers\Tenant\PrazoProvaController;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Central\Menu\MenuGroup as CentralMenuGroup;
use App\Services\Central\Menu\MenuItem as CentralMenuItem;
use App\Services\Tenant\GrupoPap\GrupoPapNavigationService;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\Filtros\FiltroSecretarioCurso;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\Grupos\GrupoMenuInstituicao;
use App\Services\Tenant\Menu\ItemMenu;
use App\Services\Tenant\Menu\ServicoMenuLateral;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

uses(TestCase::class);

/**
 * Constrói o menu tenant usando a navegação PAP simulada pelo teste.
 *
 * @param  GrupoPapNavigationService  $navigation  Serviço de navegação PAP simulado.
 * @return list<array{id: string, label: string, items: list<array<string, mixed>>}>
 */
function buildTenantSidebarMenu(GrupoPapNavigationService $navigation): array
{
    return app(ServicoMenuLateral::class, [
        'grupoPapNavigationService' => $navigation,
    ])->build();
}

it('shows the tenant audit and developer links only to their authorized roles', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')->with('Director')->andReturnTrue();
    $user->shouldReceive('hasAnyRole')
        ->with(['SuperAdmin', 'Developer'])
        ->andReturnTrue();

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnFalse();

    $group = (new GrupoMenuInstituicao)
        ->build(new ContextoMenuInstituicao($user, $gate, []));
    $items = collect($group->items)->keyBy('key');

    expect($items->get('auditoria')->isVisible())->toBeTrue()
        ->and($items->get('auditoria')->href)->toBe(route('tenant.dashboard.auditoria.index'))
        ->and($items->get('desenvolvedor')->isVisible())->toBeTrue()
        ->and($items->get('desenvolvedor')->href)->toBe(route('central.dashboard.development.index'));
});

it('hides the tenant audit and developer links from users without their roles', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')->with('Director')->andReturnFalse();
    $user->shouldReceive('hasAnyRole')
        ->with(['SuperAdmin', 'Developer'])
        ->andReturnFalse();

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnFalse();

    $group = (new GrupoMenuInstituicao)
        ->build(new ContextoMenuInstituicao($user, $gate, []));
    $items = collect($group->items)->keyBy('key');

    expect($items->get('auditoria')->isVisible())->toBeFalse()
        ->and($items->get('desenvolvedor')->isVisible())->toBeFalse();
});

it('limits the course secretary to allowed items and omits empty groups', function (): void {
    $user = Mockery::mock(User::class);
    $user->shouldReceive('hasRole')
        ->once()
        ->with('Secretario do Curso')
        ->andReturnTrue();

    $menuGroups = [
        [
            'id' => 'inicio',
            'label' => 'Início',
            'items' => [
                ['key' => 'dashboard'],
                ['key' => 'roles'],
            ],
        ],
        [
            'id' => 'comunicacao',
            'label' => 'Comunicação',
            'items' => [
                ['key' => 'avisos'],
            ],
        ],
    ];

    $filteredMenuGroups = (new FiltroSecretarioCurso)->apply($menuGroups, $user);

    expect($filteredMenuGroups)->toBe([
        [
            'id' => 'inicio',
            'label' => 'Início',
            'items' => [
                ['key' => 'dashboard'],
            ],
        ],
    ]);
});

it('returns no sidebar items for a guest tenant user', function (): void {
    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn(null);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    Gate::shouldReceive('forUser')->never();

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldNotReceive('resolve');

    expect(buildTenantSidebarMenu($navigation))->toBe([]);
});

it('serializes optional mobile metadata for tenant and central menu items', function (): void {
    $tenantItem = new ItemMenu(
        key: 'dashboard',
        title: 'Dashboard',
        href: '/dashboard',
        icon: 'LayoutGrid',
        mobilePriority: 1,
        shortTitle: 'Início',
    );
    $centralItem = new CentralMenuItem(
        key: 'tenants',
        title: 'Instituições',
        href: '/central/tenants',
        icon: 'Building2',
        mobilePriority: 2,
        shortTitle: 'Clientes',
    );

    expect($tenantItem->toArray())->toMatchArray([
        'mobile_priority' => 1,
        'short_title' => 'Início',
    ]);
    expect($centralItem->toArray())->toMatchArray([
        'mobile_priority' => 2,
        'short_title' => 'Clientes',
    ]);

    $tenantItemWithoutMobileMetadata = new ItemMenu(
        key: 'dashboard',
        title: 'Dashboard',
        href: '/dashboard',
        icon: 'LayoutGrid',
    );
    $centralItemWithoutMobileMetadata = new CentralMenuItem(
        key: 'dashboard',
        title: 'Dashboard',
        href: '/dashboard',
        icon: 'LayoutGrid',
    );

    expect(array_key_exists('mobile_priority', $tenantItemWithoutMobileMetadata->toArray()))->toBeFalse();
    expect(array_key_exists('short_title', $tenantItemWithoutMobileMetadata->toArray()))->toBeFalse();
    expect(array_key_exists('mobile_priority', $centralItemWithoutMobileMetadata->toArray()))->toBeFalse();
    expect(array_key_exists('short_title', $centralItemWithoutMobileMetadata->toArray()))->toBeFalse();
});

it('serializes stable ids for tenant and central menu groups', function (): void {
    $tenantGroup = new GrupoMenu('Plataforma', [
        new ItemMenu(
            key: 'dashboard',
            title: 'Dashboard',
            href: '/dashboard',
            icon: 'LayoutGrid',
        ),
    ], 'plataforma');
    $centralGroup = new CentralMenuGroup('Gestão de Clientes', [
        new CentralMenuItem(
            key: 'dashboard',
            title: 'Dashboard',
            href: '/dashboard',
            icon: 'LayoutGrid',
        ),
    ], 'gestao_clientes');

    expect($tenantGroup->toArray())->toMatchArray([
        'id' => 'plataforma',
        'label' => 'Plataforma',
    ]);
    expect($centralGroup->toArray())->toMatchArray([
        'id' => 'gestao_clientes',
        'label' => 'Gestão de Clientes',
    ]);
});

it('shows an aluno their assigned grupo pap without granting listing access', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Aluno', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Aluno', (array) $roles, true));
    $user->shouldReceive('isSuperAdmin')->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnFalse();
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Meu Grupo PAP',
        'href' => '/dashboard/pap/grupos/42',
        'visible' => true,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items']);
    $papGroup = collect($menu)->firstWhere('id', 'pap');

    expect($items->firstWhere('key', 'grupos-pap'))->toMatchArray([
        'title' => 'Meu Grupo PAP',
        'href' => '/dashboard/pap/grupos/42',
    ]);
    expect(array_column($papGroup['items'], 'key'))->toContain('grupos-pap');
});

it('hides student-only menu items from a superadmin even when the account also has the aluno role', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('SuperAdmin', (array) $roles, true)
            || in_array('Aluno', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Aluno', (array) $roles, true));
    $user->shouldReceive('isSuperAdmin')->andReturnTrue();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnTrue();
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Grupos PAP',
        'href' => '/dashboard/pap',
        'visible' => true,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items']);
    $keys = $items->pluck('key');

    expect($keys)
        ->not->toContain('minhas-notas')
        ->not->toContain('grelha-curricular')
        ->not->toContain('horarios');
    expect($items->every(
        fn (array $item): bool => ! array_key_exists('mobile_priority', $item),
    ))->toBeTrue();
});

it('shows student-only menu items to an aluno when their gates allow access', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Aluno', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Aluno', (array) $roles, true));
    $user->shouldReceive('isSuperAdmin')->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnTrue();
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Meu Grupo PAP',
        'href' => '/dashboard/pap/grupos/42',
        'visible' => true,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items'])->keyBy('key');
    $keys = $items->keys();

    expect(array_column($menu, 'id'))->toBe([
        'inicio',
        'academico',
        'avaliacao',
        'pap',
        'pessoas',
        'instituicao',
        'documentos',
        'comunicacao',
    ]);
    expect(array_column($menu, 'label'))->toBe([
        'Dashboard',
        'Académico',
        'Avaliação',
        'Prova de Aptidão Profissional',
        'Pessoas',
        'Instituição',
        'Documentos e Finanças',
        'Comunicação',
    ]);
    expect($keys)
        ->toContain('minhas-notas')
        ->toContain('grelha-curricular')
        ->toContain('horarios');
    expect($items->get('grupos-pap')['mobile_priority'])->toBe(4);
});

it('returns the visible tenant groups in the required item order', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => ! in_array('Secretario do Curso', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')->withAnyArgs()->andReturnTrue();
    $user->shouldReceive('isSuperAdmin')->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnTrue();
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Grupos PAP',
        'href' => '/dashboard/pap',
        'visible' => true,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $itemsByGroup = array_map(
        static fn (array $group): array => array_column($group['items'], 'key'),
        $menu,
    );
    $itemsByKey = collect($menu)
        ->flatMap(fn (array $group): array => $group['items'])
        ->keyBy('key');
    $hrefCounts = collect($menu)
        ->flatMap(fn (array $group): array => $group['items'])
        ->countBy(fn (array $item) => parse_url($item['href'], PHP_URL_PATH));

    expect(array_column($menu, 'id'))->toBe([
        'inicio',
        'academico',
        'avaliacao',
        'pap',
        'pessoas',
        'instituicao',
        'documentos',
        'comunicacao',
    ]);
    expect($itemsByGroup)->toBe([
        ['dashboard'],
        [
            'turmas',
            'inscricoes',
            'horarios',
            'grelha-curricular',
            'planificacoes',
            'minhas-aulas',
            'sumarios-aluno',
            'aulas-direcao',
        ],
        [
            'pautas',
            'solicitacao-lancamento-notas',
            'submeter-provas',
            'Calendário de Provas',
            'regras-avaliacao',
            'prazos-provas',
            'minhas-notas',
        ],
        ['grupos-pap'],
        ['alunos', 'professores', 'usuarios', 'roles'],
        [
            'classes',
            'turnos',
            'calendario-anual',
            'anos-lectivos',
            'auditoria',
            'desenvolvedor',
        ],
        [
            'documentos-escolares',
            'itens-pagaveis',
            'meu-desempenho',
            'meu-desempenho-aluno',
        ],
        ['notificacoes', 'avisos'],
    ]);
    expect($itemsByKey->get('prazos-provas')['href'])
        ->toBe(action([PrazoProvaController::class, 'index']));
    expect($itemsByKey->get('dashboard'))->toMatchArray([
        'title' => 'Dashboard',
        'short_title' => 'Dashboard',
    ]);
    expect($itemsByKey->get('submeter-provas')['title'])->toBe('Propostas de Provas');
    expect($itemsByKey->get('minhas-aulas')['title'])->toBe('Aulas e Sumários');
    expect($itemsByKey->get('sumarios-aluno')['title'])->toBe('Aulas e Sumários');
    expect($itemsByKey->get('aulas-direcao')['title'])->toBe('Aulas e Sumários');
    expect($hrefCounts->get('/dashboard/aulas'))->toBe(2);
    expect($hrefCounts->filter(
        fn (int $count, string $path): bool => $path !== '/dashboard/aulas' && $count > 1,
    ))->toBeEmpty();
});

it('shows the horarios menu item for a professor when access is allowed', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Professor', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Professor', (array) $roles, true));
    $user->shouldReceive('isSuperAdmin')->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnTrue();
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Meu Grupo PAP',
        'href' => '/dashboard/pap',
        'visible' => false,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $keys = collect($menu)->flatMap(fn (array $group): array => $group['items'])
        ->pluck('key');

    expect($keys)->toContain('horarios');
});

it('shows the horarios menu item for a director when access is allowed', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Director', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Director', (array) $roles, true));
    $user->shouldReceive('isSuperAdmin')->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnTrue();
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Grupos PAP',
        'href' => '/dashboard/pap',
        'visible' => false,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $keys = collect($menu)->flatMap(fn (array $group): array => $group['items'])
        ->pluck('key');

    expect($keys)
        ->toContain('horarios')
        ->toContain('auditoria');
});

it('uses the first matching role in the mobile priority precedence', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $roles = ['Director', 'Secretaria'];
    $hasRole = fn ($requestedRoles): bool => array_intersect((array) $requestedRoles, $roles) !== [];
    $user->shouldReceive('hasRole')->withAnyArgs()->andReturnUsing($hasRole);
    $user->shouldReceive('hasAnyRole')->withAnyArgs()->andReturnUsing($hasRole);
    $user->shouldReceive('isSuperAdmin')->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnTrue();
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Meu Grupo PAP',
        'href' => '/dashboard/pap',
        'visible' => true,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items'])->keyBy('key');

    expect($items->get('dashboard')['mobile_priority'])->toBe(1);
    expect($items->get('turmas')['mobile_priority'])->toBe(2);
    expect($items->get('pautas')['mobile_priority'])->toBe(3);
    expect($items->get('grupos-pap')['mobile_priority'])->toBe(4);
    expect($items->get('dashboard')['short_title'])->toBe('Dashboard');
    expect($items->get('inscricoes')['short_title'])->toBe('Matrículas');
    expect($items->get('relatorios')['short_title'])->toBe('Relatórios');
    expect(array_key_exists('mobile_priority', $items->get('inscricoes')))->toBeFalse();
    expect($items->get('aulas-direcao')['short_title'])->toBe('Aulas');
});

it('does not prioritize a tenant menu item denied by its gate', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Director', (array) $roles, true));
    $user->shouldReceive('hasAnyRole')
        ->withAnyArgs()
        ->andReturnUsing(fn ($roles): bool => in_array('Director', (array) $roles, true));
    $user->shouldReceive('isSuperAdmin')->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')
        ->withAnyArgs()
        ->andReturnUsing(fn (string $ability, mixed $arguments = []): bool => ! (
            $ability === 'viewAny' && $arguments === Turma::class
        ));
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Meu Grupo PAP',
        'href' => '/dashboard/pap',
        'visible' => false,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items'])->keyBy('key');

    expect($items->has('turmas'))->toBeFalse();
    expect($items->get('dashboard')['mobile_priority'])->toBe(1);
    expect($items->get('pautas')['mobile_priority'])->toBe(3);
});

it('leaves mobile priorities unset for roles without a priority map', function (): void {
    $user = Mockery::mock(new User(['instituicao_id' => null]))->makePartial();
    $user->shouldReceive('hasRole')->withAnyArgs()->andReturnFalse();
    $user->shouldReceive('hasAnyRole')->withAnyArgs()->andReturnFalse();
    $user->shouldReceive('isSuperAdmin')->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('tenant')->andReturn($guard);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('allows')->andReturnTrue();
    Gate::shouldReceive('forUser')->once()->with($user)->andReturn($gate);

    $navigation = Mockery::mock(GrupoPapNavigationService::class);
    $navigation->shouldReceive('resolve')->once()->with($user)->andReturn([
        'title' => 'Grupo PAP',
        'href' => '/dashboard/pap',
        'visible' => false,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items']);

    expect($items->isNotEmpty())->toBeTrue();
    expect($items->every(
        fn (array $item): bool => ! array_key_exists('mobile_priority', $item),
    ))->toBeTrue();
});
