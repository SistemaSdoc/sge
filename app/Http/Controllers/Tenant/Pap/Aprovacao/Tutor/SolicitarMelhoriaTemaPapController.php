<?php

namespace App\Http\Controllers\Tenant\Pap\Aprovacao\Tutor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Aprovacao\SolicitarCorrecoesTemaPapRequest;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Aprovacao\DecisaoTemaTutorService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SolicitarMelhoriaTemaPapController extends Controller
{
    public function __construct(
        private readonly DecisaoTemaTutorService $decisaoTemaTutorService,
    ) {}

    /**
     * Apresenta ao tutor o formulário para solicitar melhoria do tema.
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ): Response {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('solicitarMelhoriaComoTutor', $grupoPap);

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/tutor/solicitar-melhoria', [
            'grupoPap' => $grupoPap->only(
                'id',
                'nome_grupo',
                'tema_grupo',
                'estudo_caso',
                'problema',
                'objectivo_geral',
                'objectivos_especificos'
            ),
            'turma' => $turma->only('nome'),
            'routeContext' => 'instituicao',
            'routeParams' => [
                'instituicao' => $instituicao->id,
                'cursoTutelado' => $cursoTutelado->id,
                'cursoClasse' => $cursoClasse->id,
                'cursoClasseTurno' => $cursoClasseTurno->id,
                'turma' => $turma->id,
                'grupoPap' => $grupoPap->id,
            ],
        ]);
    }

    /**
     * Regista um pedido de melhoria do tema feito pelo tutor.
     */
    public function store(
        SolicitarCorrecoesTemaPapRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('solicitarMelhoriaComoTutor', $grupoPap);

        $resultado = $this->decisaoTemaTutorService->solicitarCorrecoes(
            $grupoPap,
            $user,
            $request->validated()['correcoes'],
        );

        if (! $resultado) {
            return to_route('tenant.dashboard.pap.grupos.tema', $grupoPap)
                ->withErrors(['grupo' => 'Este tema não pode receber melhorias neste momento.']);
        }

        $auditLogger->record(
            $request,
            $user,
            AuditEvent::ACTION_PAP_THEME_IMPROVEMENT_REQUESTED,
            $grupoPap,
            'Tema PAP',
            ['corrections_count' => count($request->validated()['correcoes'])],
        );

        return to_route('tenant.dashboard.pap.grupos.tema', $grupoPap)
            ->with('toast', [
                'type' => 'warning',
                'message' => 'Correções solicitadas aos alunos.',
            ]);
    }
}
