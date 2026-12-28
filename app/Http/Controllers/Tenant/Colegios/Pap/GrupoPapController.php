<?php

namespace App\Http\Controllers\Tenant\Colegios\Pap;

use App\Actions\Tenant\GrupoPap\CreateGrupoPap;
use App\Actions\Tenant\Pap\Defesa\DefinirDataDefesa;
use App\Enums\TemaPapStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\GrupoPap\StoreRequest;
use App\Http\Requests\Tenant\Pap\Defesa\DefinirDataDefesaRequest;
use App\Http\Resources\Tenant\GrupoPap\IndexResource;
use App\Http\Resources\Tenant\Pap\Grupo\GrupoPapDetalhePageResource;
use App\Http\Resources\Tenant\Pap\Tema\TemaPapRevisaoResource;
use App\Models\Central\AnoLectivo;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\TemaPapRevisao;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Consultas\PrepararDetalheGrupoPapService;
use App\Traits\NotificaGrupoPap;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class GrupoPapController extends Controller
{
    use NotificaGrupoPap;

    public function __construct(
        private readonly DefinirDataDefesa $definirDataDefesa,
        private readonly PrepararDetalheGrupoPapService $prepararDetalheGrupoPapService,
    ) {}

    /**
     * Lista os grupos PAP visíveis ao utilizador do colégio.
     */
    public function index()
    {
        $this->authorize('viewAny', GrupoPap::class);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $instituicaoId = $user ? $user->instituicaoFiltro() : null;

        $anoLectivoId = request('ano_lectivo_id')
            ?? AnoLectivo::where('activo', 1)->first()?->id;

        $grupos = GrupoPap::with([
            'professor.user:id,nome',
            'turma.cursoClasseTurno.turno:id,nome',
            'turma.cursoClasseTurno.cursoClasse.classe:id,nome',
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso:id,nome',
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao:id,nome',
            'elementos.aluno.inscricao.candidato:id,nome',
        ])->when($instituicaoId, fn ($query) => $query->whereHas(
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
            fn ($query) => $query->where('instituicao_id', $instituicaoId)
        ))
            ->when($anoLectivoId, fn ($query) => $query->whereHas(
                'turma',
                fn ($query) => $query->where('ano_lectivo_id', $anoLectivoId)
            ))
            ->latest()->paginate(10)->withQueryString();

        $grupos->getCollection()->transform(function ($grupo) use ($user) {
            $grupo->can = [
                'view' => $user->can('view', $grupo),
                'update' => $user->can('update', $grupo),
                'delete' => $user->can('delete', $grupo),
                'definirData' => $user->can('definirData', $grupo),
            ];

            return $grupo;
        });

        return Inertia::render('tenant/pap/index', [
            'gruposPap' => IndexResource::collection($grupos),
            'anoLectivoId' => $anoLectivoId,
            'anosLectivos' => AnoLectivo::all(),
            'can' => [
                'create' => $user->can('create', GrupoPap::class),
            ],
        ]);
    }

    /**
     * Cria um grupo PAP no contexto do colégio.
     */
    public function store(
        StoreRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        CreateGrupoPap $createGrupoPap,
    ) {
        $this->authorize('create', GrupoPap::class);

        $grupo = $createGrupoPap->handle($turma, $request->validated());

        return to_route('tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.show', [
            'colegio' => $instituicao->id,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'turma' => $turma->id,
            'grupoPap' => $grupo->id,
        ]);
    }

    /**
     * Carrega o grupo PAP no tenant tutelado e prepara os seus detalhes.
     */
    public function show(
        string $colegio,
        string $cursoTutelado,
        string $cursoClasse,
        string $cursoClasseTurno,
        string $turma,
        string $grupoPap,
        string $papSection = 'overview',
    ) {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $instituicao = Instituicao::findOrFail($user->instituicao_id);

        abort_unless($user->can('grupopap.view'), 403);

        $isReadOnlyCourseSecretary = $user->hasRole('Secretario do Curso');

        $canApprovePapTheme = $user->can('grupopap.aprovar');
        $canReviewWorkAsCoordination = ! $user->hasAnyRole(['Director', 'Subdirector'])
            && $canApprovePapTheme;
        $canDefineDefenseDate = $user->can('grupopap.definirData');
        $canBancaCreate = $user->can('bancajuripap.create');
        $canBancaUpdate = $user->can('bancajuripap.update');
        $canBancaDelete = $user->can('bancajuripap.delete');
        $canAtualizarNota = $user->can('elementogrupopap.atualizarNota');

        $shared = CursoTuteladoShared::query()
            ->where('tenant_tutor_id', tenancy()->tenant->getTenantKey())
            ->where('curso_tutelado_tutelado_id', $cursoTutelado)
            ->where('status', 'activo')
            ->firstOrFail();

        $canViewBanca = ! $user->hasRole('Aluno')
            && $shared->curso_id !== null
            && CursoTutelado::query()
                ->where('tipo_tutela', 'propria')
                ->whereHas('instituicaoCurso', fn ($query) => $query
                    ->where('instituicao_id', $user->instituicao_id)
                    ->where('curso_id', $shared->curso_id))
                ->exists();

        if ($isReadOnlyCourseSecretary) {
            abort_unless(
                $user->instituicao?->tipo === 'instituto'
                    && $shared->curso_id !== null
                    && $user->cursosSecretariados()
                        ->whereHas('instituicaoCurso', fn ($query) => $query->where('curso_id', $shared->curso_id))
                        ->exists(),
                404,
            );
        }

        $tenantTutelado = Tenant::query()->findOrFail($shared->tenant_tutelado_id);

        return $tenantTutelado->run(function () use (
            $user,
            $instituicao,
            $colegio,
            $cursoTutelado,
            $cursoClasse,
            $cursoClasseTurno,
            $turma,
            $grupoPap,
            $papSection,
            $shared,
            $isReadOnlyCourseSecretary,
            $canApprovePapTheme,
            $canReviewWorkAsCoordination,
            $canViewBanca,
            $canDefineDefenseDate,
            $canBancaCreate,
            $canBancaUpdate,
            $canBancaDelete,
            $canAtualizarNota,
        ) {
            $colegioModel = Instituicao::findOrFail($colegio);

            $cursoTuteladoModel = CursoTutelado::query()
                ->whereKey($cursoTutelado)
                ->whereHas('instituicaoCurso', fn ($query) => $query->where('instituicao_id', $colegioModel->id))
                ->when($isReadOnlyCourseSecretary, fn ($query) => $query->whereHas(
                    'instituicaoCurso',
                    fn ($query) => $query->where('curso_id', $shared->curso_id),
                ))
                ->firstOrFail();

            $cursoClasseModel = CursoClasse::query()
                ->whereKey($cursoClasse)
                ->where('curso_tutelado_id', $cursoTuteladoModel->id)
                ->firstOrFail();

            $cursoClasseTurnoModel = CursoClasseTurno::query()
                ->whereKey($cursoClasseTurno)
                ->where('curso_classe_id', $cursoClasseModel->id)
                ->firstOrFail();

            $turmaModel = Turma::query()
                ->whereKey($turma)
                ->where('curso_classe_turno_id', $cursoClasseTurnoModel->id)
                ->firstOrFail();

            $grupoPapModel = GrupoPap::query()
                ->whereKey($grupoPap)
                ->where('turma_id', $turmaModel->id)
                ->firstOrFail();

            return $this->showFromTenant(
                $instituicao,
                $colegioModel,
                $cursoTuteladoModel,
                $cursoClasseModel,
                $cursoClasseTurnoModel,
                $turmaModel,
                $grupoPapModel,
                $user,
                $isReadOnlyCourseSecretary,
                $canApprovePapTheme,
                $canReviewWorkAsCoordination,
                $canViewBanca,
                $canDefineDefenseDate,
                $canBancaCreate,
                $canBancaUpdate,
                $canBancaDelete,
                $canAtualizarNota,
                $papSection,
            );
        });
    }

    /**
     * Define a data de defesa do grupo PAP através do contexto do colégio.
     */
    public function definirData(
        DefinirDataDefesaRequest $request,
        string $colegio,
        string $cursoTutelado,
        string $cursoClasse,
        string $cursoClasseTurno,
        string $turma,
        string $grupoPap,
    ) {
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

        abort_if($user->hasRole('Secretario do Curso'), 403);

        abort_unless($user->can('grupopap.definirData'), 403);

        $shared = CursoTuteladoShared::query()
            ->where('tenant_tutor_id', tenancy()->tenant->getTenantKey())
            ->where('curso_tutelado_tutelado_id', $cursoTutelado)
            ->where('status', 'activo')
            ->firstOrFail();

        Tenant::query()->findOrFail($shared->tenant_tutelado_id)->run(function () use (
            $colegio,
            $cursoTutelado,
            $cursoClasse,
            $cursoClasseTurno,
            $turma,
            $grupoPap,
            $request,
        ): void {
            $colegioModel = Instituicao::findOrFail($colegio);

            $cursoTuteladoModel = CursoTutelado::query()
                ->whereKey($cursoTutelado)
                ->whereHas('instituicaoCurso', fn ($query) => $query->where('instituicao_id', $colegioModel->id))
                ->firstOrFail();

            $cursoClasseModel = CursoClasse::query()
                ->whereKey($cursoClasse)
                ->where('curso_tutelado_id', $cursoTuteladoModel->id)
                ->firstOrFail();

            $cursoClasseTurnoModel = CursoClasseTurno::query()
                ->whereKey($cursoClasseTurno)
                ->where('curso_classe_id', $cursoClasseModel->id)
                ->firstOrFail();

            $turmaModel = Turma::query()
                ->whereKey($turma)
                ->where('curso_classe_turno_id', $cursoClasseTurnoModel->id)
                ->firstOrFail();

            $grupoPapModel = GrupoPap::query()
                ->whereKey($grupoPap)
                ->where('turma_id', $turmaModel->id)
                ->firstOrFail();

            abort_unless($grupoPapModel->status_aprovacao === TemaPapStatus::APROVADO, 422);

            $this->definirDataDefesa->handle($grupoPapModel, $request->validated());

            $this->notificarDataDefesaDefinida($grupoPapModel->fresh());
        });

        return to_route('tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.banca', $params)
            ->with('toast', [
                'type' => 'success',
                'message' => 'Data e local da defesa definidos com sucesso!',
            ]);
    }

    /**
     * Prepara a resposta do detalhe do grupo no tenant onde os dados residem.
     */
    private function showFromTenant(
        Instituicao $instituicao,
        Instituicao $colegioModel,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
        User $user,
        bool $isReadOnlyCourseSecretary,
        bool $canApprovePapTheme,
        bool $canReviewWorkAsCoordination,
        bool $canViewBanca,
        bool $canDefineDefenseDate,
        bool $canBancaCreate,
        bool $canBancaUpdate,
        bool $canBancaDelete,
        bool $canAtualizarNota,
        string $papSection,
    ) {
        $instituicaoTutoraModel = $instituicao;

        $nomeCurso = $cursoTutelado->instituicaoCurso?->curso?->nome;

        $this->prepararDetalheGrupoPapService->prepararDetalhe($grupoPap);

        $cursoTutelado->load(['instituicaoCurso.curso']);

        $trabalho = $grupoPap->trabalhoPap;

        $canManageTheme = $canApprovePapTheme && $grupoPap->podeSerAprovado();

        $revisaoActual = $canManageTheme
            ? $grupoPap->revisoesTema()
                ->where('estado', TemaPapRevisao::ESTADO_AGUARDA_VALIDACAO)
                ->with('correcoes')
                ->orderByDesc('numero')
                ->first()
            : null;

        $canDefineDefenseDate = $canDefineDefenseDate
            && $grupoPap->status_aprovacao === TemaPapStatus::APROVADO
            && $instituicaoTutoraModel->id === $user->instituicao_id;

        $canManageWorkAsCoordination = $canReviewWorkAsCoordination
            && $trabalho?->podeSerAnalisadoPelaCoordenacao();

        $canViewWorkVersions = $user?->can('grupopap.view') && $trabalho !== null;

        $detalhesPaginados = $this->prepararDetalheGrupoPapService->detalhesPaginados($grupoPap);

        $params = [
            'colegio' => $colegioModel->id,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'turma' => $turma->id,
            'grupoPap' => $grupoPap->id,
        ];

        $canUpdateElementNotes = ! $isReadOnlyCourseSecretary
            && $canAtualizarNota
            && ! is_null($grupoPap->data_defesa)
            && ! $grupoPap->data_defesa->isFuture()
            && $grupoPap->jurados()->exists();

        $pageProps = (new GrupoPapDetalhePageResource([
            'user' => $user,
            'grupoPap' => $grupoPap,
            'instituicaoTutora' => $instituicaoTutoraModel,
            'instituicao' => $instituicao,
            'cursoTutelado' => $cursoTutelado,
            'cursoClasse' => $cursoClasse,
            'cursoClasseTurno' => $cursoClasseTurno,
            'turma' => $turma,
            'anosLectivos' => AnoLectivo::all(),
            'historico' => $this->prepararDetalheGrupoPapService->historico(
                $grupoPap,
                (string) $instituicaoTutoraModel->getKey(),
                $nomeCurso,
                $instituicaoTutoraModel->sigla,
            ),
            'trabalho' => $this->prepararDetalheGrupoPapService->detalhesTrabalho(
                $grupoPap,
                $instituicaoTutoraModel,
                $nomeCurso,
                $instituicaoTutoraModel->sigla,
            ),
            'detalhes' => $detalhesPaginados,
            'canViewBanca' => $canViewBanca,
            'canUpdateElementNotes' => $canUpdateElementNotes,
        ]))->resolve(request());

        $pageProps['colegio'] = [
            'id' => $colegioModel->id,
            'nome' => $colegioModel->nome,
        ];
        $pageProps['routeContext'] = 'colegio';
        $pageProps['params'] = $params;
        $pageProps['grupo'] = [
            'id' => $grupoPap->id,
            'nome' => $grupoPap->nome_grupo,
            'routeContext' => 'colegio',
            'params' => $params,
            'can' => [
                'verBanca' => $canViewBanca,
                'verListaGrupos' => true,
            ],
            'turma' => ['nome' => $turma->nome],
        ];
        $pageProps['correcoesTema'] = $revisaoActual
            ? (new TemaPapRevisaoResource($revisaoActual))->resolve(request())
            : [];
        $pageProps['can'] = [
            'update' => false,
            'definirData' => ! $isReadOnlyCourseSecretary && $canDefineDefenseDate,
            'definirDataQuandoTemaAprovado' => ! $isReadOnlyCourseSecretary
                && $user->can('grupopap.definirData')
                && $instituicaoTutoraModel->id === $user->instituicao_id,
            'delete' => false,
            'corrigirTema' => ! $isReadOnlyCourseSecretary && $user?->can('corrigirTema', $grupoPap),
            'aprovar' => ! $isReadOnlyCourseSecretary && $canManageTheme,
            'reprovar' => ! $isReadOnlyCourseSecretary && $canManageTheme,
            'solicitarMelhoria' => ! $isReadOnlyCourseSecretary && $canManageTheme,
            'aprovarComoTutor' => false,
            'solicitarMelhoriaComoTutor' => false,
            'definirTema' => false,
            'submeter' => ! $isReadOnlyCourseSecretary && $user?->can('submeterTrabalho', $grupoPap),
            'aprovarTrabalhoComoTutor' => false,
            'solicitarCorrecaoComoTutor' => false,
            'aprovarComoCoordenacao' => ! $isReadOnlyCourseSecretary && $canManageWorkAsCoordination,
            'solicitarCorrecaoComoCoordenacao' => ! $isReadOnlyCourseSecretary && $canManageWorkAsCoordination,
            'coordenacaoTutora' => ! $isReadOnlyCourseSecretary
                && $canApprovePapTheme
                && $instituicaoTutoraModel->id === $user->instituicao_id,
            'downloadVersao' => ! $isReadOnlyCourseSecretary && $canViewWorkVersions,
            'elementos' => [
                'create' => false,
                'atualizarNota' => $canUpdateElementNotes,
                'delete' => false,
            ],
            'verBanca' => $canViewBanca,
            'banca' => [
                'create' => ! $isReadOnlyCourseSecretary && $canBancaCreate
                    && ! is_null($grupoPap->data_defesa)
                    && $instituicaoTutoraModel?->id === $user->instituicao_id,
                'createQuandoDataDefinida' => ! $isReadOnlyCourseSecretary
                    && $user->can('bancajuripap.create')
                    && $instituicaoTutoraModel?->id === $user->instituicao_id,
                'update' => ! $isReadOnlyCourseSecretary && $canBancaUpdate
                    && $instituicaoTutoraModel?->id === $user->instituicao_id,
                'delete' => ! $isReadOnlyCourseSecretary && $canBancaDelete
                    && $instituicaoTutoraModel?->id === $user->instituicao_id,
            ],
        ];

        $component = match ($papSection) {
            'overview' => 'tenant/cursos-tutelados/classes/turnos/turmas/pap/show',
            'tema' => 'tenant/cursos-tutelados/classes/turnos/turmas/pap/tema/index',
            'trabalho' => 'tenant/cursos-tutelados/classes/turnos/turmas/pap/trabalho/index',
            'integrantes' => 'tenant/cursos-tutelados/classes/turnos/turmas/pap/elementos/index',
            'banca' => 'tenant/cursos-tutelados/classes/turnos/turmas/pap/banca/index',
            'documentos' => 'tenant/cursos-tutelados/classes/turnos/turmas/pap/documentos/index',
            'historico' => 'tenant/cursos-tutelados/classes/turnos/turmas/pap/historico/index',
            default => abort(404),
        };

        return Inertia::render($component, $pageProps);
    }
}
