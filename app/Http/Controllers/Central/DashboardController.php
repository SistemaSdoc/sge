<?php

namespace App\Http\Controllers\Central;

use App\Models\Central\User;
use App\Services\Central\DashboardService;
use App\Services\Central\TenantMetricsService;
use Illuminate\Routing\Controller;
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
        ]);
    }
}
