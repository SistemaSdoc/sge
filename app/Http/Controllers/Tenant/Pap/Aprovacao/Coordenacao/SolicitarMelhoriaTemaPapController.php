<?php

namespace App\Http\Controllers\Tenant\Pap\Aprovacao\Coordenacao;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Aprovacao\SolicitarMelhoriaTemaPapRequest;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Aprovacao\DecisaoTemaCoordenacaoService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class SolicitarMelhoriaTemaPapController extends Controller
{
    public function __construct(
        private readonly DecisaoTemaCoordenacaoService $decisaoTemaCoordenacaoService,
    ) {}

    /**
     * Encaminha a coordenação para o tema com os campos de correção nos acordeões.
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ): RedirectResponse {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        abort_unless(! $user->hasAnyRole(['Director', 'Subdirector']), 403);

        Gate::forUser($user)->authorize('solicitarMelhoria', $grupoPap);

        return to_route('tenant.dashboard.pap.grupos.tema', $grupoPap);
    }

    /**
     * Regista um pedido de melhoria do tema pela coordenação.
     */
    public function store(
        SolicitarMelhoriaTemaPapRequest $request,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        abort_unless(! $user->hasAnyRole(['Director', 'Subdirector']), 403);

        Gate::forUser($user)->authorize('solicitarMelhoria', $grupoPap);

        $dados = $request->validated();

        $resultado = $this->decisaoTemaCoordenacaoService->solicitarMelhoria(
            $grupoPap,
            $user,
            $dados['recomendacao'] ?? null,
            null,
            $dados['correcoes'],
        );

        if (! $resultado) {
            return to_route('tenant.dashboard.pap.grupos.tema', $grupoPap)
                ->withErrors(['grupo' => 'Não é possível solicitar melhoria neste momento.']);
        }

        $auditLogger->record(
            $request,
            $user,
            AuditEvent::ACTION_PAP_THEME_IMPROVEMENT_REQUESTED,
            $grupoPap,
            'Tema PAP',
            ['corrections_count' => count($dados['correcoes'])],
        );

        return to_route('tenant.dashboard.pap.grupos.tema', $grupoPap)
            ->with('toast', [
                'type' => 'warning',
                'message' => 'Correções solicitadas aos alunos.',
            ]);
    }
}
