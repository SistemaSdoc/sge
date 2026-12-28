<?php

namespace App\Http\Controllers\Central;

use App\Enums\TenantStatus;
use App\Models\Central\Tenant;
use App\Models\Tenant\User;
use App\Services\Central\DashboardService;
use App\Services\Central\TenantMetricsService;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(DashboardService $dashboard, TenantMetricsService $metrics)
    {
        $dados = $dashboard->getData();

        $dados['total_utilizadores'] = cache()->remember(
            'central.total_utilizadores',
            now()->addSeconds(4),
            fn () => $metrics->totalUtilizadoresEscolas(),
        );

        return Inertia::render('central/dashboard/index', [
            'dashboard' => $dados,
            'marco' => [
                'datas' => cache()->remember(
                    'central.marco.datas',
                    now()->addSeconds(4),
                    fn () => $this->datasDeCriacao(),
                ),
                'agora' => now()->valueOf(),
            ],
        ]);
    }

    /**
     * Instantes (ms) de criação de todos os utilizadores de todas as instituições,
     * por ordem. Cada marco é a data em que o utilizador de ordem N foi criado.
     *
     * @return array<int, int>
     */
    private function datasDeCriacao(): array
    {
        return Tenant::query()
            ->whereIn('status', [TenantStatus::ACTIVE, TenantStatus::TRIAL, TenantStatus::SUSPENDED])
            ->get()
            ->flatMap(fn (Tenant $tenant) => $tenant->run(
                fn () => User::withoutCentralSupport()->pluck('created_at')->all()
            ))
            ->filter()
            ->map(fn ($data) => Carbon::parse($data)->valueOf())
            ->sort()
            ->values()
            ->all();
    }
}