<?php

namespace App\Http\Controllers\Tenant\Pap\Trabalho\Tutor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Trabalho\SolicitarCorrecaoTrabalhoPapRequest;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Services\Tenant\Pap\Trabalho\RevisaoTrabalhoPapTutorService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class SolicitarCorrecaoTrabalhoPapController extends Controller
{
    public function __construct(
        private readonly RevisaoTrabalhoPapTutorService $revisaoTrabalhoPapTutorService,
    ) {}

    /**
     * Regista um pedido de correcção do trabalho feito pelo tutor.
     */
    public function store(
        SolicitarCorrecaoTrabalhoPapRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('solicitarCorrecaoTrabalhoComoTutor', $grupoPap);

        $validated = $request->validated();

        $trabalho = $grupoPap->trabalhoPap;
        if (! $trabalho || ! $trabalho->podeSerAnalisadoPeloTutor()) {
            return to_route('tenant.dashboard.pap.grupos.trabalho', [
                'grupoPap' => $grupoPap,
            ])
                ->withErrors(['trabalho' => 'O trabalho não está disponível para análise do tutor.']);
        }

        $this->revisaoTrabalhoPapTutorService->solicitarCorrecao(
            $trabalho,
            $user,
            $validated['comentario'],
            $request->file('ficheiro'),
        );
        $auditLogger->record(
            $request,
            $user,
            AuditEvent::ACTION_PAP_WORK_CORRECTION_REQUESTED,
            $trabalho,
            'Trabalho PAP',
            ['stage' => 'tutor', 'correction_file_provided' => $request->hasFile('ficheiro')],
        );

        return to_route('tenant.dashboard.pap.grupos.trabalho', [
            'grupoPap' => $grupoPap,
        ])
            ->with('toast', [
                'type' => 'warning',
                'message' => 'Correção solicitada ao aluno.',
            ]);
    }
}
