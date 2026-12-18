<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Actions\Tenant\GrupoPap\DeleteGrupoPap;
use App\Actions\Tenant\Pap\Grupo\CreateGrupoPap;
use App\Actions\Tenant\Pap\Grupo\UpdateGrupoPap;
use App\Enums\TemaPapStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Grupo\ActualizarGrupoPapRequest;
use App\Http\Requests\Tenant\Pap\Grupo\CriarGrupoPapIndependenteRequest;
use App\Http\Requests\Tenant\Pap\Grupo\CriarGrupoPapRequest;
use App\Http\Resources\Tenant\Pap\Grupo\GrupoPapCriacaoIndependentePageResource;
use App\Http\Resources\Tenant\Pap\Grupo\GrupoPapCriacaoPageResource;
use App\Http\Resources\Tenant\Pap\Grupo\GrupoPapEdicaoPageResource;
use App\Http\Resources\Tenant\Pap\Grupo\GrupoPapIndexPageResource;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Notifications\Pap\GrupoCriadoNotification;
use App\Services\Tenant\AnoLectivo\AnoLectivoResolverService;
use App\Services\Tenant\Pap\Consultas\ListarGruposPapService;
use App\Services\Tenant\Pap\Consultas\PrepararDetalheGrupoPapService;
use App\Services\Tenant\Pap\Consultas\PrepararFormularioGrupoPapService;
use App\Services\Tenant\Pap\Consultas\PrepararGrupoPapDetalhePageService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class GrupoPapController extends Controller
{
    private const GRUPOS_POR_PAGINA = 10;

    /**
     * Recebe os serviços de consulta e as operações de escrita do grupo.
     */
    public function __construct(
        private readonly AnoLectivoResolverService $anoLectivoResolverService,
        private readonly ListarGruposPapService $listarGruposPapService,
        private readonly PrepararFormularioGrupoPapService $prepararFormularioGrupoPapService,
        private readonly PrepararDetalheGrupoPapService $prepararDetalheGrupoPapService,
        private readonly PrepararGrupoPapDetalhePageService $prepararGrupoPapDetalhePageService,
        private readonly CreateGrupoPap $createGrupoPap,
        private readonly UpdateGrupoPap $updateGrupoPap,
        private readonly DeleteGrupoPap $deleteGrupoPap,
    ) {}

    /**
     * Lista os grupos PAP acessíveis ao utilizador.
     */
    public function index(Request $request): Response
    {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('viewAny', GrupoPap::class);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $isReadOnlyCourseSecretary = $user->hasRole('Secretario do Curso');

        $search = $request->string('search')->toString();

        $anoLectivoId = filled($request->input('ano_lectivo_id'))
            ? $request->input('ano_lectivo_id')
            : $this->anoLectivoResolverService->obterAnoLectivoDefault();

        $instituicaoIdFiltro = $request->input('instituicao_id');

        if (
            ! $instituicaoIdFiltro
            && ! ($user->hasRole('Secretario do Curso') && $user->instituicao?->tipo === 'instituto')
        ) {
            $instituicaoIdFiltro = $user->instituicao_id;
        }

        $cursoIdFiltro = $request->input('curso_id') ?: null;
        $turmaIdFiltro = $request->input('turma_id');
        $turmaIdFiltro = is_scalar($turmaIdFiltro) ? (string) $turmaIdFiltro : null;
        $tutorIdFiltro = $request->input('tutor_id');
        $tutorIdFiltro = is_scalar($tutorIdFiltro) ? (string) $tutorIdFiltro : null;

        $todosGrupos = $this->listarGruposPapService->listar(
            $user,
            $anoLectivoId,
            $instituicaoIdFiltro,
            $cursoIdFiltro,
            $search,
        );

        $gruposSemPesquisa = $todosGrupos;

        if ($todosGrupos->isEmpty() && filled($search)) {
            $gruposSemPesquisa = $this->listarGruposPapService->listar(
                user: $user,
                anoLectivoId: $anoLectivoId,
                instituicaoIdFiltro: $instituicaoIdFiltro,
                cursoIdFiltro: $cursoIdFiltro,
            );
        }

        $gruposParaOpcoesFiltro = $todosGrupos->isEmpty()
            ? $gruposSemPesquisa
            : $todosGrupos;

        $turmasFiltro = $gruposParaOpcoesFiltro
            ->map(fn (GrupoPap $grupo): ?array => $grupo->turma ? [
                'id' => (string) $grupo->turma->getKey(),
                'nome' => $grupo->turma->nome,
            ] : null)
            ->filter()
            ->unique('id')
            ->sortBy('nome')
            ->values();

        $tutoresFiltro = $gruposParaOpcoesFiltro
            ->map(fn (GrupoPap $grupo): ?array => $grupo->professor?->user?->nome ? [
                'id' => (string) $grupo->professor->getKey(),
                'nome' => $grupo->professor->user->nome,
            ] : null)
            ->filter()
            ->unique('id')
            ->sortBy('nome')
            ->values();

        $gruposBase = $todosGrupos
            ->when(
                $turmaIdFiltro,
                fn ($grupos) => $grupos->filter(
                    fn (GrupoPap $grupo): bool => (string) $grupo->turma_id === (string) $turmaIdFiltro,
                ),
            )
            ->when(
                $tutorIdFiltro,
                fn ($grupos) => $grupos->filter(
                    fn (GrupoPap $grupo): bool => (string) $grupo->professor_tutor_id === (string) $tutorIdFiltro,
                ),
            );

        $temaAprovado = static fn (GrupoPap $grupo): bool => $grupo->status_aprovacao === TemaPapStatus::APROVADO;

        $gruposResumo = [
            'semTutor' => $gruposBase
                ->filter(fn (GrupoPap $grupo): bool => blank($grupo->professor?->user?->nome))
                ->count(),
            'semProjeto' => $gruposBase
                ->filter(fn (GrupoPap $grupo): bool => blank($grupo->tema_grupo))
                ->count(),
            'prontosParaDefesa' => $gruposBase
                ->filter($temaAprovado)
                ->count(),
        ];

        $estadosSelecionados = [
            'semTutor' => $request->boolean('sem_tutor'),
            'semProjeto' => $request->boolean('sem_projeto'),
            'prontosParaDefesa' => $request->boolean('prontos_para_defesa'),
        ];

        $gruposFiltrados = $gruposBase;

        if (\in_array(true, $estadosSelecionados, true)) {
            $gruposFiltrados = $gruposBase->filter(
                fn (GrupoPap $grupo): bool => (
                    $estadosSelecionados['semTutor']
                    && blank($grupo->professor?->user?->nome)
                ) || (
                    $estadosSelecionados['semProjeto']
                    && blank($grupo->tema_grupo)
                ) || (
                    $estadosSelecionados['prontosParaDefesa']
                    && $temaAprovado($grupo)
                ),
            );
        }

        $emptyReason = null;

        if ($gruposFiltrados->isEmpty()) {
            $emptyReason = match (true) {
                $gruposSemPesquisa->isEmpty() => 'sem-dados',
                filled($search) && $todosGrupos->isEmpty() => 'pesquisa',
                $gruposBase->isEmpty() => 'filtros',
                default => 'estado',
            };
        }

        $paginaAtual = LengthAwarePaginator::resolveCurrentPage();

        $grupos = new LengthAwarePaginator(
            $gruposFiltrados->forPage($paginaAtual, self::GRUPOS_POR_PAGINA)->values(),
            $gruposFiltrados->count(),
            self::GRUPOS_POR_PAGINA,
            $paginaAtual,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        if ($grupos->getCollection()->isEmpty() && $grupos->total() > 0) {
            $emptyReason = 'pagina';
        }

        $cursosTutelados = $this->listarGruposPapService->cursosTutelados(
            $user,
            $instituicaoIdFiltro
        );

        $cursosFiltro = $this->listarGruposPapService->opcoesFiltroCurso($cursosTutelados);

        $instituicoes = $this->listarGruposPapService->instituicoesPAP($user);

        $anosLectivos = AnoLectivo::all();

        $params = compact(
            'user',
            'instituicaoIdFiltro',
            'cursoIdFiltro',
            'search',
            'anoLectivoId',
            'anosLectivos',
            'grupos',
            'emptyReason',
            'gruposResumo',
            'turmasFiltro',
            'tutoresFiltro',
            'cursosTutelados',
            'cursosFiltro',
            'instituicoes',
        );

        return Inertia::render(
            'tenant/pap/index',
            (new GrupoPapIndexPageResource($params))->resolve($request),
        );
    }

    /**
     * Apresenta o formulário de criação de um grupo PAP.
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
    ) {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        $options = $this->prepararFormularioGrupoPapService->opcoesCriacao($cursoTutelado, $turma);

        $anosLectivos = AnoLectivo::all();

        $dadosPagina = compact(
            'instituicao',
            'cursoTutelado',
            'cursoClasse',
            'cursoClasseTurno',
            'turma',
            'anosLectivos',
            'options',
        );

        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/pap/create',
            (new GrupoPapCriacaoPageResource($dadosPagina))->resolve(request()),
        );
    }

    /**
     * Cria um grupo PAP e os seus elementos.
     */
    public function store(
        CriarGrupoPapRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        TenantAuditLogger $auditLogger,
    ) {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        $grupo = $this->createGrupoPap->handle($turma, $request->validated());
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_PAP_GROUP_CREATED,
            $grupo,
            $grupo->nome_grupo,
            ['member_count' => $grupo->elementos()->count()],
        );

        $alunosUsers = $grupo->alunos->map->user->filter();

        Notification::send($alunosUsers, new GrupoCriadoNotification($grupo));

        return to_route('tenant.dashboard.instituicoes.cursos-tutelados.classes.turnos.turmas.pap.show', [
            'instituicao' => $instituicao->id,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'turma' => $turma->id,
            'grupoPap' => $grupo->id,
        ]);
    }

    /**
     * Apresenta os detalhes, elementos e banca de um grupo PAP.
     */
    public function show(GrupoPap $grupoPap): Response
    {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('view', $grupoPap);

        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/pap/show',
            $this->prepararGrupoPapDetalhePageService->preparar($grupoPap, request()),
        );
    }

    /**
     * Apresenta o formulário de edição do grupo PAP.
     */
    public function edit(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ) {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('update', $grupoPap);

        $options = $this->prepararFormularioGrupoPapService->opcoesEdicao(
            $cursoTutelado,
            $turma,
            $grupoPap
        );

        $form = [
            'professores' => $options['professores'],
            'alunos' => $options['alunos'],
            'grupoPap' => $grupoPap,
        ];

        $anosLectivos = AnoLectivo::all();

        $dadosPagina = compact(
            'instituicao',
            'cursoTutelado',
            'cursoClasse',
            'cursoClasseTurno',
            'turma',
            'anosLectivos',
            'form',
            'user',
            'grupoPap',
        );

        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/pap/edit',
            (new GrupoPapEdicaoPageResource($dadosPagina))->resolve(request()),
        );
    }

    /**
     * Actualiza os dados e os elementos de um grupo PAP.
     */
    public function update(
        ActualizarGrupoPapRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ) {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('update', $grupoPap);

        $before = [
            'member_count' => $grupoPap->elementos()->count(),
            'professor_tutor_id' => $grupoPap->professor_tutor_id,
        ];
        $this->updateGrupoPap->handle($grupoPap, $request->validated());
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_PAP_GROUP_UPDATED,
            $grupoPap,
            $grupoPap->nome_grupo,
            [
                'before' => $before,
                'after' => [
                    'member_count' => $grupoPap->elementos()->count(),
                    'professor_tutor_id' => $grupoPap->professor_tutor_id,
                ],
            ],
        );

        return to_route('tenant.dashboard.instituicoes.cursos-tutelados.classes.turnos.turmas.pap.show', [
            'instituicao' => $instituicao->id,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'turma' => $turma->id,
            'grupoPap' => $grupoPap->id,
        ])->with('toast', [
            'type' => 'success',
            'message' => 'Grupo PAP actualizado com sucesso!',
        ]);
    }

    /**
     * Remove um grupo PAP e os seus registos dependentes.
     */
    public function destroy(
        Request $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        TenantAuditLogger $auditLogger,
    ) {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('delete', $grupoPap);

        if ($grupoPap->elementos()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Não é possível remover o grupo enquanto tiver alunos. Remova primeiro todos os alunos.',
            ]);

            return back();
        }

        $this->deleteGrupoPap->handle($grupoPap);
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_PAP_GROUP_DELETED,
            $grupoPap,
            $grupoPap->nome_grupo,
            [],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Grupo PAP removido com sucesso.',
        ]);

        return to_route('tenant.dashboard.grupos-pap.index');
    }

    /**
     * Devolve as classes de 13.º ano para o curso tutelado seleccionado.
     */
    public function classes(Request $request, Instituicao $instituicao)
    {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        return response()->json(
            $this->prepararFormularioGrupoPapService->classesParaGrupo((string) $request->input('curso_tutelado_id'))
        );
    }

    /**
     * Devolve os turnos para a classe seleccionada.
     */
    public function turnos(Request $request, Instituicao $instituicao)
    {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        return response()->json(
            $this->prepararFormularioGrupoPapService->turnosParaGrupo((string) $request->input('curso_classe_id'))
        );
    }

    /**
     * Devolve as turmas para o turno seleccionado.
     */
    public function turmas(Request $request, Instituicao $instituicao)
    {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        $anoLectivoId = filled($request->input('ano_lectivo_id'))
            ? (string) $request->input('ano_lectivo_id')
            : $this->anoLectivoResolverService->obterAnoLectivoDefault();

        return response()->json(
            $this->prepararFormularioGrupoPapService->turmasParaGrupo(
                (string) $request->input('curso_classe_turno_id'),
                $anoLectivoId,
            )
        );
    }

    /**
     * Devolve professores e alunos disponíveis para o grupo PAP a criar.
     */
    public function formOptions(Request $request, Instituicao $instituicao)
    {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        return response()->json(
            $this->prepararFormularioGrupoPapService->opcoesFormularioIndependente(
                (string) $request->input('curso_tutelado_id'),
                (string) $request->input('turma_id'),
            )
        );
    }

    /**
     * Devolve os alunos disponíveis para uma turma.
     */
    public function alunosDisponiveis(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
    ) {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        return response()->json(
            $this->prepararFormularioGrupoPapService->alunosDisponiveisParaTurma($turma)
        );
    }

    /**
     * Apresenta o formulário independente de criação de grupo PAP.
     */
    public function createIndependente(Instituicao $instituicao)
    {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $cursosTutelados = $this->listarGruposPapService->cursosTutelados($user)
            ->map(fn (array $curso): array => [
                'id' => $curso['id'],
                'nome' => $curso['nome'],
            ])
            ->values();

        $dadosPagina = compact(
            'instituicao',
            'cursosTutelados',
            'user',
        );

        return Inertia::render(
            'tenant/pap/create',
            (new GrupoPapCriacaoIndependentePageResource($dadosPagina))->resolve(request()),
        );
    }

    /**
     * Cria um grupo PAP a partir do formulário independente.
     */
    public function storeIndependente(
        CriarGrupoPapIndependenteRequest $request,
        Instituicao $instituicao,
        TenantAuditLogger $auditLogger,
    ) {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('create', GrupoPap::class);

        $validated = $request->validated();

        $turma = Turma::with('cursoClasseTurno.cursoClasse')->findOrFail($validated['turma_id']);

        $grupo = $this->createGrupoPap->handle($turma, $validated);
        $auditLogger->record(
            $request,
            Auth::guard('tenant')->user(),
            AuditEvent::ACTION_PAP_GROUP_CREATED,
            $grupo,
            $grupo->nome_grupo,
            ['member_count' => $grupo->elementos()->count()],
        );

        $alunosUsers = $grupo->alunos->map->user->filter();

        Notification::send($alunosUsers, new GrupoCriadoNotification($grupo));

        return to_route('tenant.dashboard.grupos-pap.index', [
            'ano_lectivo_id' => $turma->ano_lectivo_id,
        ])->with('toast', [
            'type' => 'success',
            'message' => 'Grupo PAP criado com sucesso!',
        ]);
    }
}
