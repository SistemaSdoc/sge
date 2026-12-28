<?php

namespace App\Http\Middleware;

use App\Enums\TemaPapStatus;
use App\Enums\TrabalhoPapStatus;
use App\Services\Central\Menu\SidebarMenuService as CentralSidebarMenu;
use App\Services\Tenant\Menu\ServicoMenuLateral as TenantSidebarMenu;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $isTenant = tenancy()->initialized;

        $guard = $isTenant ? 'tenant' : 'web';

        $user = $request->user($guard)?->load('roles.permissions');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'isTenant' => $isTenant,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'nome' => $user->nome,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                ] : null,
                'isMinisterio' => $guard === 'web'
                    && (bool) $request->user('web')?->hasRole('ministerio'),
            ],
            'papStatuses' => fn () => [
                'tema' => TemaPapStatus::options(),
                'temaHistorico' => TemaPapStatus::options(historical: true),
                'trabalho' => TrabalhoPapStatus::options(),
            ],
            'sidebar' => fn () => $isTenant
                ? app(TenantSidebarMenu::class)->build()
                : app(CentralSidebarMenu::class)->build(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state')
                || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
