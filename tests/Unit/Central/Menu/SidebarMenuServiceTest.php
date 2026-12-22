<?php

use App\Models\Tenant\User;
use App\Services\Central\Menu\SidebarMenuService;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

uses(TestCase::class);

it('shows a developers group to a developer with the central diagnostic link', function (): void {
    $user = Mockery::mock(User::class);
    $user->shouldReceive('hasRole')->with('ministerio')->once()->andReturnFalse();
    $user->shouldReceive('hasRole')->with('SuperAdmin')->once()->andReturnFalse();
    $user->shouldReceive('hasAnyRole')
        ->with(['SuperAdmin', 'Developer'])
        ->once()
        ->andReturnTrue();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('web')->andReturn($guard);

    $menu = app(SidebarMenuService::class)->build();
    $developersGroup = collect($menu)->firstWhere('id', 'desenvolvedores');

    expect($developersGroup)->toMatchArray([
        'label' => 'Desenvolvedores',
        'items' => [
            [
                'key' => 'desenvolvedor',
                'title' => 'Diagnóstico do sistema',
                'href' => route('central.dashboard.development.index'),
                'icon' => 'Code2',
            ],
        ],
    ]);
});

it('hides the developers group from users without central developer access', function (): void {
    $user = Mockery::mock(User::class);
    $user->shouldReceive('hasRole')->with('ministerio')->once()->andReturnFalse();
    $user->shouldReceive('hasRole')->with('SuperAdmin')->once()->andReturnFalse();
    $user->shouldReceive('hasAnyRole')
        ->with(['SuperAdmin', 'Developer'])
        ->once()
        ->andReturnFalse();

    $guard = Mockery::mock();
    $guard->shouldReceive('user')->once()->andReturn($user);
    Auth::shouldReceive('guard')->once()->with('web')->andReturn($guard);

    $menu = app(SidebarMenuService::class)->build();

    expect(collect($menu)->firstWhere('id', 'desenvolvedores'))->toBeNull();
});
