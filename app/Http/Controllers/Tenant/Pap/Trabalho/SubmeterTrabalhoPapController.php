<?php

namespace App\Http\Controllers\Tenant\Pap\Trabalho;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Trabalho\SubmeterTrabalhoPapRequest;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Services\Tenant\Pap\Trabalho\SubmissaoTrabalhoPapService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class SubmeterTrabalhoPapController extends Controller
{
    public function __construct(
        private readonly SubmissaoTrabalhoPapService $submissaoTrabalhoPapService,
    ) {}

    /**
     * Recebe uma nova versão do trabalho submetida pelo aluno.
     */
    public function store(
        SubmeterTrabalhoPapRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        $user = Auth::guard('tenant')->user();
        Gate::forUser($user)->authorize('submeterTrabalho', $grupoPap);
        $validated = $request->validated();
        $trabalho = $grupoPap->trabalhoPap;
        if (! $trabalho || ! $trabalho->podeSerSubmetido()) {
            return to_route('tenant.dashboard.pap.grupos.trabalho', [
                'grupoPap' => $grupoPap,
            ])
                ->withErrors(['ficheiro' => 'O trabalho não pode ser submetido neste momento.']);
        }

        $this->submissaoTrabalhoPapService->submeter(
            $trabalho,
            $user,
            $validated['ficheiro'],
        );
        $auditLogger->record(
            $request,
            $user,
            AuditEvent::ACTION_PAP_WORK_SUBMITTED,
            $trabalho,
            'Trabalho PAP',
            ['submission' => 'new_version'],
        );

        return to_route('tenant.dashboard.pap.grupos.trabalho', [
            'grupoPap' => $grupoPap,
        ])
            ->with('toast', [
                'type' => 'success',
                'message' => 'Trabalho submetido com sucesso. Aguarda revisão do professor tutor.',
            ]);
    }
}
