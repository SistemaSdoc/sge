<?php

namespace App\Http\Controllers\Central;

use App\Models\Central\User;
use App\Services\Central\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(DashboardService $dashboard): Response|RedirectResponse
    {
        $user = auth('web')->user();

        if (
            $user instanceof User
            && $user->hasRole('Developer')
            && ! $user->hasRole('SuperAdmin')
        ) {
            return to_route('central.dashboard.development.index');
        }

        return Inertia::render('central/dashboard/index', [
            'dashboard' => $dashboard->getData(),
        ]);
    }
}
