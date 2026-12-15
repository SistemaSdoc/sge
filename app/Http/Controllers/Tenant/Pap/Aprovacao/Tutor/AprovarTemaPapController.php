<?php

namespace App\Http\Controllers\Tenant\Pap\Aprovacao\Tutor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Aprovacao\AprovarTemaPapRequest;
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

class AprovarTemaPapController extends Controller
{
    public function __construct(
        private readonly DecisaoTemaTutorService $decisaoTemaTutorService,
    ) {}

    /**
     * Apresenta o formulário para encaminhar o tema à coordenação.
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ): Response {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        abort_unless(! $user->hasAnyRole(['Director', 'Subdirector']), 403);

        Gate::forUser($user)->authorize('aprovarComoTutor', $grupoPap);

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/tutor/enviar-para-coordenacao', [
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
     * Regista a validação do tema pelo tutor e envia-o à coordenação.
     */
    public function store(
        AprovarTemaPapRequest $request,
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

        abort_unless(! $user->hasAnyRole(['Director', 'Subdirector']), 403);

        Gate::forUser($user)->authorize('aprovarComoTutor', $grupoPap);

        $resultado = $this->decisaoTemaTutorService->enviarParaCoordenacao(
            $grupoPap,
            $user,
            $request->validated()['comentario'] ?? null,
        );

        if (! $resultado) {
            return to_route('tenant.dashboard.pap.grupos.tema', $grupoPap)
                ->withErrors(['grupo' => 'Este tema não pode ser enviado à coordenação neste momento.']);
        }

        $auditLogger->record(
            $request,
            $user,
            AuditEvent::ACTION_PAP_THEME_SENT_TO_COORDINATION,
            $grupoPap,
            'Tema PAP',
            ['status_aprovacao' => $grupoPap->fresh()->status_aprovacao],
        );

        return to_route('tenant.dashboard.pap.grupos.tema', $grupoPap)
            ->with('toast', [
                'type' => 'success',
                'message' => 'Tema enviado para a coordenação.',
            ]);
    }
}
