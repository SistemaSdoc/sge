<?php

use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Central\Menu\MenuItem as CentralMenuItem;
use App\Services\Tenant\GrupoPap\GrupoPapNavigationService;
use App\Services\Tenant\Menu\Filtros\FiltroSecretarioCurso;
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
 * @return list<array{label: string, items: list<array<string, mixed>>}>
 */
function buildTenantSidebarMenu(GrupoPapNavigationService $navigation): array
{
    return app(ServicoMenuLateral::class, [
        'grupoPapNavigationService' => $navigation,
    ])->build();
}

it('limits the course secretary to allowed items and omits empty groups', function (): void {
    $user = Mockery::mock(User::class);
    $user->shouldReceive('hasRole')
        ->once()
        ->with('Secretario do Curso')
        ->andReturnTrue();

    $menuGroups = [
        [
            'label' => 'Plataforma',
            'items' => [
                ['key' => 'dashboard'],
                ['key' => 'roles'],
            ],
        ],
        [
            'label' => 'Comunicação',
            'items' => [
                ['key' => 'avisos'],
            ],
        ],
    ];

    $filteredMenuGroups = (new FiltroSecretarioCurso)->apply($menuGroups, $user);

    expect($filteredMenuGroups)->toBe([
        [
            'label' => 'Plataforma',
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
        'href' => '/aluno/grupo-pap',
        'visible' => true,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items']);

    expect($items->firstWhere('key', 'grupos-pap'))->toMatchArray([
        'title' => 'Meu Grupo PAP',
        'href' => '/aluno/grupo-pap',
    ]);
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
        'href' => '/dashboard/grupos-pap',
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
        'href' => '/aluno/grupo-pap',
        'visible' => true,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items'])->keyBy('key');
    $keys = $items->keys();

    expect($keys)
        ->toContain('minhas-notas')
        ->toContain('grelha-curricular')
        ->toContain('horarios');
    expect($items->get('grupos-pap')['mobile_priority'])->toBe(4);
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
        'href' => '/professor/grupo-pap',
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
        'href' => '/dashboard/grupos-pap',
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
        'href' => '/dashboard/grupo-pap',
        'visible' => false,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items'])->keyBy('key');

    expect($items->get('dashboard')['mobile_priority'])->toBe(1);
    expect($items->get('turmas')['mobile_priority'])->toBe(2);
    expect($items->get('pautas')['mobile_priority'])->toBe(3);
    expect($items->get('relatorios')['mobile_priority'])->toBe(4);
    expect($items->get('dashboard')['short_title'])->toBe('Início');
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
        'href' => '/dashboard/grupo-pap',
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
        'href' => '/dashboard/grupo-pap',
        'visible' => false,
    ]);

    $menu = buildTenantSidebarMenu($navigation);
    $items = collect($menu)->flatMap(fn (array $group): array => $group['items']);

    expect($items->isNotEmpty())->toBeTrue();
    expect($items->every(
        fn (array $item): bool => ! array_key_exists('mobile_priority', $item),
    ))->toBeTrue();
});
