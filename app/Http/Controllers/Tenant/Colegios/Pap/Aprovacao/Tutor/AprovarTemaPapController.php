<?php

namespace App\Http\Controllers\Tenant\Colegios\Pap\Aprovacao\Tutor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Aprovacao\AprovarTemaPapRequest;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Aprovacao\DecisaoTemaTutorService;
use App\Services\Tenant\Pap\Contexto\ExecutarAcaoNoGrupoPapTutelado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AprovarTemaPapController extends Controller
{
    public function __construct(
        private readonly DecisaoTemaTutorService $decisaoTemaTutorService,
        private readonly ExecutarAcaoNoGrupoPapTutelado $executarAcaoNoGrupoPapTutelado,
    ) {}

    /**
     * Apresenta o formulário para encaminhar o tema à coordenação.
     */
    public function create(
        Instituicao $instituicao,
        string $colegio,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ): Response {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        abort_unless(! $user->hasAnyRole(['Director', 'Subdirector']), 403);

        $tenantTutoraId = (string) tenancy()->tenant->getTenantKey();
        $proposta = $this->executarAcaoNoGrupoPapTutelado->executar(
            $colegio,
            (string) $cursoTutelado->getKey(),
            (string) $cursoClasse->getKey(),
            (string) $cursoClasseTurno->getKey(),
            (string) $turma->getKey(),
            (string) $grupoPap->getKey(),
            $user,
            function (GrupoPap $grupoPap) use ($user): array {
                Gate::forUser($user)->authorize('aprovarComoTutor', $grupoPap);

                return [
                    'grupoPap' => $grupoPap->only(
                        'id',
                        'nome_grupo',
                        'tema_grupo',
                        'estudo_caso',
                        'problema',
                        'objectivo_geral',
                        'objectivos_especificos',
                    ),
                    'turma' => $grupoPap->turma?->only('nome'),
                ];
            },
            $tenantTutoraId,
        );

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/decisoes/tutor/enviar-para-coordenacao', [
            ...$proposta,
            'routeContext' => 'colegio',
            'routeParams' => [
                'colegio' => $colegio,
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
        string $colegio,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ): RedirectResponse {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $params = compact(
            'colegio',
            'cursoTutelado',
            'cursoClasse',
            'cursoClasseTurno',
            'turma',
            'grupoPap',
        );

        abort_unless(! $user->hasAnyRole(['Director', 'Subdirector']), 403);

        $dados = $request->validated();
        $tenantTutoraId = (string) tenancy()->tenant->getTenantKey();
        $resultado = $this->executarAcaoNoGrupoPapTutelado->executar(
            $colegio,
            (string) $cursoTutelado->getKey(),
            (string) $cursoClasse->getKey(),
            (string) $cursoClasseTurno->getKey(),
            (string) $turma->getKey(),
            (string) $grupoPap->getKey(),
            $user,
            function (GrupoPap $grupoPap, string $actorTenantId) use ($user, $dados): bool {
                Gate::forUser($user)->authorize('aprovarComoTutor', $grupoPap);

                return $this->decisaoTemaTutorService->enviarParaCoordenacao(
                    $grupoPap,
                    $user,
                    $dados['comentario'] ?? null,
                    $actorTenantId,
                );
            },
            $tenantTutoraId,
        );

        if (! $resultado) {
            return to_route('tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.tema', $params)
                ->withErrors(['grupo' => 'Este tema não pode ser enviado à coordenação neste momento.']);
        }

        return to_route('tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.tema', $params)
            ->with('toast', [
                'type' => 'success',
                'message' => 'Tema enviado para a coordenação.',
            ]);
    }
}
