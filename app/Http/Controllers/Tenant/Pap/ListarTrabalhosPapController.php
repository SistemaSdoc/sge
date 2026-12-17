<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Http\Controllers\Controller;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Consultas\PrepararListagemPapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ListarTrabalhosPapController extends Controller
{
    public function index(
        Request $request,
        PrepararListagemPapService $prepararListagemPapService,
    ): Response {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('viewAny', GrupoPap::class);

        return Inertia::render(
            'tenant/pap/trabalhos/index',
            $prepararListagemPapService->preparar($request, $user, 'trabalhos'),
        );
    }
}
