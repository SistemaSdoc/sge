<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Inscricao\StoreInscricaoRequest;
use App\Http\Requests\Tenant\UpdateInscricaoRequest;
use App\Http\Resources\Tenant\Inscricao\InscricaoResource;
use App\Http\Resources\Tenant\Inscricao\InscricaoShowResource;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Inscricao;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\User;
use App\Services\Tenant\AnoLectivo\AnoLectivoResolverService;
use App\Services\Tenant\InscricaoService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class InscricaoController extends Controller
{
    public function __construct(
        private readonly AnoLectivoResolverService $anoLectivoResolverService,
        private InscricaoService $inscricaoService
    ) {}

    /**
     * Resolve os labels e flags de acordo com o tipo de instituição do utilizador.
     *
     * @return array{label: string, label_plural: string, tem_nota_teste: bool}
     */
    private function resolveContextoInstituicao(): array
    {
        return [
            'label' => 'Matrícula',
            'label_plural' => 'Matrículas',
            'tem_nota_teste' => true,
        ];
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Inscricao::class);

        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $instituicaoId = Auth::guard('tenant')->user()?->instituicaoFiltro();
        $secretariadoCourseIds = $user->hasRole('Secretario do Curso')
            ? $user->cursosSecretariados()->select('curso_tutelado.id')
            : null;
        $contexto = $this->resolveContextoInstituicao();

        $anoLectivoId = filled(request('ano_lectivo_id'))
            ? request('ano_lectivo_id')
            : $this->anoLectivoResolverService->obterAnoLectivoDefault();

        $inscricoes = Inscricao::with([
            'candidato:id,nome',
            'aluno' => fn ($query) => $query->withTrashed()->select('id', 'inscricao_id'),
            'cursoClasseTurno.turno:id,nome',
            'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso:id,nome',
            'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao:id,nome',
            'anoLectivo:id,nome',
        ])
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->whereHas('candidato')
                        ->whereDoesntHave('aluno', fn ($alunoQuery) => $alunoQuery->onlyTrashed());
                })->orWhereHas(
                    'aluno',
                    fn ($alunoQuery) => $alunoQuery
                        ->withTrashed()
                        ->whereHas(
                            'pagamentos',
                            fn ($pagamentoQuery) => $pagamentoQuery->withTrashed()
                        )
                );
            })
            ->when(
                $instituicaoId,
                fn ($q) => $q->whereHas(
                    'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
                    fn ($q) => $q->where('instituicao_id', $instituicaoId)
                )
            )->when(
                $secretariadoCourseIds !== null,
                fn ($q) => $q->whereHas(
                    'cursoClasseTurno.cursoClasse',
                    fn ($q) => $q->whereIn('curso_tutelado_id', $secretariadoCourseIds),
                )
            )->when(
                $anoLectivoId,
                fn ($q) => $q->where('ano_lectivo_id', $anoLectivoId)
            )->search($request->string('search')->toString())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('tenant/inscricoes/index', [
            'inscricoes' => [
                'data' => InscricaoResource::collection($inscricoes->items())->toArray($request),
                'current_page' => $inscricoes->currentPage(),
                'last_page' => $inscricoes->lastPage(),
            ],
            'anosLectivos' => AnoLectivo::query()
                ->select('id', 'nome')
                ->orderByDesc('data_inicio')
                ->get(),
            'anoLectivoActual' => $anoLectivoId,
            'filters' => $request->only('search'),
            'can' => [
                'create' => $user->can('create', Inscricao::class)
                    && (! $user->hasRole('Secretario do Curso') || $user->cursosSecretariados()->exists()),
            ],
            'cursosParaMatricula' => $user->hasRole('Secretario do Curso')
                ? $user->cursosSecretariados()
                    ->with('instituicaoCurso.curso:id,nome')
                    ->get()
                    ->map(fn (CursoTutelado $curso): array => [
                        'id' => $curso->getKey(),
                        'nome' => $curso->instituicaoCurso?->curso?->nome ?? 'Curso',
                    ])
                    ->values()
                : [],
            'entity_label' => $contexto['label'],
            'entity_label_plural' => $contexto['label_plural'],
            'tem_nota_teste' => $contexto['tem_nota_teste'],
        ]);
    }

    public function create()
    {
        $this->authorize('create', Inscricao::class);

        $user = Auth::guard('tenant')->user();
        $instituicaoId = $user->instituicao_id;
        $cursoTuteladoId = request()->string('curso_tutelado_id')->toString();
        $contexto = $this->resolveContextoInstituicao();

        if ($user->hasRole('Secretario do Curso')) {
            abort_unless($cursoTuteladoId !== '', 404);

            CursoTutelado::query()
                ->whereKey($cursoTuteladoId)
                ->whereHas('secretarios', fn ($query) => $query->whereKey($user->getKey()))
                ->whereHas('instituicaoCurso', fn ($query) => $query->where('instituicao_id', $instituicaoId))
                ->firstOrFail();
        }

        $anoLectivoId = request('ano_lectivo_id')
            ?? $this->anoLectivoResolverService->obterAnoLectivoDefault();

        $cursoTuteladoSelecionado = $user->hasRole('Secretario do Curso')
            ? CursoTutelado::query()->findOrFail($cursoTuteladoId)
            : null;

        $cursoClasses = CursoClasse::with([
            'classe:id,nome',
            'cursoTutelado.instituicaoCurso.curso:id,nome,deleted_at',
            'turnos.turno:id,nome',
            'turnos.turmas' => fn ($q) => $q
                ->where('ano_lectivo_id', $anoLectivoId)
                ->select('id', 'nome', 'curso_classe_turno_id'),
        ])->whereHas(
            'cursoTutelado.instituicaoCurso',
            fn ($q) => $q->where('instituicao_id', $instituicaoId)
        )->when(
            $user->hasRole('Secretario do Curso'),
            fn ($query) => $query->whereHas(
                'cursoTutelado.secretarios',
                fn ($secretarios) => $secretarios->whereKey($user->getKey()),
            )->whereHas('cursoTutelado', fn ($courses) => $courses->whereKey($cursoTuteladoId)),
        )->get()
            ->reject(fn (CursoClasse $cursoClasse) => $cursoClasse
                ->cursoTutelado?->instituicaoCurso?->curso?->trashed())
            ->values();

        $cursos = $cursoClasses
            ->groupBy(function ($cct) {
                return $cct->cursoTutelado->instituicaoCurso->id;
            })
            ->map(function ($group) {
                $primeiro = $group->first();

                $classes = $group->map(function ($cursoClasse) {
                    return [
                        'id' => $cursoClasse->classe->id,
                        'nome' => $cursoClasse->classe->nome,
                        'turnos' => $cursoClasse->turnos->map(fn ($cursoClasseTurno) => [
                            'id' => $cursoClasseTurno->id,
                            'nome' => $cursoClasseTurno->turno->nome,
                            'turmas' => $cursoClasseTurno->turmas->map(fn ($turma) => [
                                'id' => $turma->id,
                                'nome' => $turma->nome,
                            ])->values(),
                        ])->values(),
                    ];
                })->values();

                return [
                    'id' => $primeiro->cursoTutelado->instituicaoCurso->id,
                    'curso_tutelado_id' => $primeiro->cursoTutelado->id,
                    'nome' => $primeiro->cursoTutelado->instituicaoCurso->curso->nome,
                    'classes' => $classes,
                ];
            })
            ->values();

        $anosLectivos = AnoLectivo::query()
            ->select('id', 'nome', 'data_inicio', 'data_fim')
            ->orderByDesc('data_inicio')
            ->get();

        return Inertia::render('tenant/inscricoes/create', [
            'cursos' => $cursos,
            'anosLectivos' => $anosLectivos,
            'anoLectivoId' => $anoLectivoId,
            'anoLectivoActual' => $anoLectivoId,
            'cursoTuteladoId' => $user->hasRole('Secretario do Curso') ? $cursoTuteladoId : null,
            'cursoInstituicaoId' => $cursoTuteladoSelecionado?->instituicaoCurso?->id,
            'entity_label' => $contexto['label'],
            'entity_label_plural' => $contexto['label_plural'],
            'tem_nota_teste' => $contexto['tem_nota_teste'],
        ]);
    }

    public function store(StoreInscricaoRequest $request, TenantAuditLogger $auditLogger)
    {
        $this->authorize('create', Inscricao::class);

        $instituicao = Instituicao::findOrFail(Auth::guard('tenant')->user()->instituicao_id);
        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $instituicao, $actor, $auditLogger): void {
            $inscricao = $this->inscricaoService->criar($request->validated(), $instituicao);
            $inscricao->loadMissing('aluno');
            $auditLogger->record(
                $request,
                $actor,
                AuditEvent::ACTION_ENROLLMENT_CREATED,
                $inscricao,
                "Matrícula {$inscricao->getKey()}",
                [
                    'status' => ['before' => null, 'after' => $inscricao->status],
                    'ano_lectivo_id' => ['before' => null, 'after' => $inscricao->ano_lectivo_id],
                    'aluno_id' => ['before' => null, 'after' => $inscricao->aluno?->getKey()],
                ],
            );
        });

        $user = Auth::guard('tenant')->user();

        return redirect()->route('tenant.dashboard.inscricoes.index', [
            'ano_lectivo_id' => $request->validated('ano_lectivo_id') ?? $request->input('ano_lectivo_id'),
        ]);
    }

    public function show(Inscricao $inscricao)
    {
        $this->authorize('view', $inscricao);
        $contexto = $this->resolveContextoInstituicao();

        $inscricao->load([
            'candidato:id,nome,bi,numero_estudante,email,telefone,morada,nacionalidade,naturalidade,filiacao,data_nascimento',
            'cursoClasseTurno.turno:id,nome',
            'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso:id,nome',
            'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao:id,nome',
            'anoLectivo:id,nome',
            'aluno' => fn ($query) => $query->withTrashed()->select('id', 'inscricao_id'),
        ]);

        return Inertia::render('tenant/inscricoes/show', [
            'inscricao' => (new InscricaoShowResource($inscricao))->resolve(),
            'entity_label' => $contexto['label'],
            'entity_label_plural' => $contexto['label_plural'],
            'tem_nota_teste' => $contexto['tem_nota_teste'],
        ]);
    }

    public function update(
        UpdateInscricaoRequest $request,
        Inscricao $inscricao,
        TenantAuditLogger $auditLogger,
    ) {
        $this->authorize('update', $inscricao);

        /** @var User $actor */
        $actor = $request->user();
        $before = [
            'nota_teste' => $inscricao->nota_teste,
            'status' => $inscricao->status,
        ];
        DB::transaction(function () use ($request, $actor, $inscricao, $before, $auditLogger): void {
            $this->inscricaoService->atualizarNotaTeste($inscricao, $request->validated('nota_teste'));
            $inscricao->refresh();
            $auditLogger->record(
                $request,
                $actor,
                AuditEvent::ACTION_ENROLLMENT_UPDATED,
                $inscricao,
                "Matrícula {$inscricao->getKey()}",
                [
                    'nota_teste' => ['before' => $before['nota_teste'], 'after' => $inscricao->nota_teste],
                    'status' => ['before' => $before['status'], 'after' => $inscricao->status],
                ],
            );
        });

        return redirect()->route('tenant.dashboard.inscricoes.index');
    }

    // Cancelar Matrícula de um aluno
    public function destroy(Request $request, Inscricao $inscricao, TenantAuditLogger $auditLogger)
    {
        $this->authorize('cancelar', $inscricao);

        /** @var User $actor */
        $actor = $request->user();
        $statusAnterior = $inscricao->status;
        DB::transaction(function () use ($request, $actor, $inscricao, $statusAnterior, $auditLogger): void {
            $this->inscricaoService->cancelar($inscricao);
            $auditLogger->record(
                $request,
                $actor,
                AuditEvent::ACTION_ENROLLMENT_CANCELLED,
                $inscricao,
                "Matrícula {$inscricao->getKey()}",
                ['status' => ['before' => $statusAnterior, 'after' => $inscricao->status]],
            );
        });

        return redirect()->route('tenant.dashboard.inscricoes.index');
    }

    public function reativar(Request $request, Inscricao $inscricao, TenantAuditLogger $auditLogger)
    {
        $this->authorize('reativar', $inscricao);

        /** @var User $actor */
        $actor = $request->user();
        $statusAnterior = $inscricao->status;
        DB::transaction(function () use ($request, $actor, $inscricao, $statusAnterior, $auditLogger): void {
            $this->inscricaoService->reativar($inscricao);
            $auditLogger->record(
                $request,
                $actor,
                AuditEvent::ACTION_ENROLLMENT_REACTIVATED,
                $inscricao,
                "Matrícula {$inscricao->getKey()}",
                ['status' => ['before' => $statusAnterior, 'after' => $inscricao->status]],
            );
        });

        return redirect()->route('tenant.dashboard.inscricoes.index');
    }
}
