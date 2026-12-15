<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\PeriodoProva;
use App\Http\Controllers\Controller;
use App\Models\Central\AnoLectivo;
use App\Models\Central\Disciplina;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\Classe;
use App\Models\Tenant\JustificativaNaoSubmissao;
use App\Models\Tenant\PrazoProva;
use App\Models\Tenant\Professor;
use App\Models\Tenant\SubmissaoProva;
use App\Models\Tenant\User;
use App\Notifications\Professor\JustificativaAvaliadaNotificacao;
use App\Notifications\Professor\PrazoProvaNotificacao;
use App\Services\Tenant\PrazoNotificacaoService;
use App\Services\Tenant\ProvaService;
use App\Services\Tenant\TenantAuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PrazoProvaController extends Controller
{
    private const DIAS_PRAZO_EXTRA = 3;

    public function __construct(
        private ProvaService $provaService,
        private PrazoNotificacaoService $notificacaoService
    ) {}

    private function getInstituicaoId(): ?string
    {
        return auth()->user()->instituicao_id;
    }

    private function periodosOptions(): array
    {
        return collect(PeriodoProva::valores())
            ->map(fn ($v) => ['value' => $v, 'label' => $v])
            ->values()
            ->toArray();
    }

    // ============================================================
    // LISTAGEM DE SUBMISSÕES (index) e PRAZOS (lista)
    // ============================================================

    /**
     * Lista de SUBMISSÕES (quem já submeteu).
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', PrazoProva::class);

        $instituicaoId = $this->getInstituicaoId();

        $this->marcarExpirados();

        $disciplinaFiltrada = $request->disciplina_id && $request->disciplina_id !== 'todas'
            ? Disciplina::find($request->disciplina_id)
            : null;

        $submissoes = SubmissaoProva::query()
            ->whereHas('prazo', fn ($q) => $q->where('instituicao_id', $instituicaoId))
            ->where('estado', '!=', 'substituido')
            ->with([
                'disciplina',
                'prazo.disciplina',
                'prazo.classe',
                'professor.user',
                'turma.cursoClasseTurno.cursoClasse.classe',
            ])
            ->when(
                $request->status && $request->status !== 'todos',
                fn ($q) => $q->where('estado', $request->status)
            )
            ->when(
                $request->disciplina_id && $request->disciplina_id !== 'todas',
                function ($query) use ($request): void {
                    $disciplinaId = $request->disciplina_id;

                    $query->where(function ($submissoes) use ($disciplinaId): void {
                        $submissoes
                            ->where('submissoes_provas.disciplina_id', $disciplinaId)
                            ->orWhereHas(
                                'prazo',
                                fn ($prazo) => $prazo->where('disciplina_id', $disciplinaId)
                            )
                            ->orWhere(function ($submissoesGlobais) use ($disciplinaId): void {
                                $submissoesGlobais
                                    ->whereNull('submissoes_provas.disciplina_id')
                                    ->whereHas('prazo', fn ($prazo) => $prazo
                                        ->whereNull('disciplina_id')
                                        ->whereNull('classe_id'))
                                    ->whereExists(function ($atribuicoes) use ($disciplinaId): void {
                                        $atribuicoes
                                            ->selectRaw('1')
                                            ->from('turma_disciplina_professor as tdp')
                                            ->join('classe_turno_disciplina as ctd', 'tdp.classe_turno_disciplina_id', '=', 'ctd.id')
                                            ->join('curso_classe_turno as cct', 'ctd.curso_classe_turno_id', '=', 'cct.id')
                                            ->join('curso_classe as cc', 'cct.curso_classe_id', '=', 'cc.id')
                                            ->join('classes as c', 'cc.classe_id', '=', 'c.id')
                                            ->whereColumn('tdp.professor_id', 'submissoes_provas.professor_id')
                                            ->whereColumn('tdp.turma_id', 'submissoes_provas.turma_id')
                                            ->where('ctd.disciplina_id', $disciplinaId)
                                            ->whereIn('c.ordem', [10, 11, 12, 13]);
                                    });
                            });
                    });
                }
            )
            ->when(
                $request->classe_id && $request->classe_id !== 'todas',
                function ($query) use ($request): void {
                    $classeId = $request->classe_id;

                    $query->where(function ($submissoes) use ($classeId): void {
                        $submissoes
                            ->where('submissoes_provas.classe_id', $classeId)
                            ->orWhereHas(
                                'prazo',
                                fn ($prazo) => $prazo->where('classe_id', $classeId)
                            )
                            ->orWhereHas(
                                'turma.cursoClasseTurno.cursoClasse',
                                fn ($cursoClasse) => $cursoClasse->where('classe_id', $classeId)
                            );
                    });
                }
            )
            ->when(
                $request->ano_letivo && $request->ano_letivo !== 'todos',
                fn ($q) => $q->whereHas(
                    'prazo',
                    fn ($q2) => $q2->where('ano_letivo', $request->ano_letivo)
                )
            )
            ->orderBy('data_submissao', 'desc')
            ->paginate(20)
            ->withQueryString();

        $disciplinasPorSubmissao = $this->mapearDisciplinasPorSubmissao($submissoes->getCollection());

        $submissoes->through(fn ($sub) => $this->formatarSubmissaoParaLista(
            $sub,
            $disciplinaFiltrada,
            $disciplinasPorSubmissao[$sub->id] ?? []
        ));

        $base = SubmissaoProva::query()
            ->whereHas('prazo', fn ($q) => $q->where('instituicao_id', $instituicaoId))
            ->where('estado', '!=', 'substituido');

        $totais = [
            'total' => (clone $base)->count(),
            'pendentes' => (clone $base)->where('estado', 'pendente')->count(),
            'aprovadas' => (clone $base)->where('estado', 'aprovado')->count(),
            'rejeitadas' => (clone $base)->where('estado', 'rejeitado')->count(),
        ];

        return Inertia::render('tenant/diretor/prazos/index', [
            'submissoes' => $submissoes,
            'totais' => $totais,
            'filters' => $request->only(['status', 'disciplina_id', 'classe_id', 'ano_letivo']),
            'disciplinas' => Disciplina::query()
                ->where('status', 1)
                ->orderBy('nome')
                ->get(['id', 'nome'])
                ->map(fn (Disciplina $disciplina): array => [
                    'id' => (string) $disciplina->id,
                    'nome' => $disciplina->nome,
                ])
                ->values(),
            'classes' => Classe::orderBy('nome')->get(['id', 'nome', 'nivel_ensino']),
            'periodos' => $this->periodosOptions(),
        ]);
    }

    /**
     * Lista de PRAZOS criados (visão global de prazos, com progresso).
     */
    public function lista(Request $request)
    {
        $this->authorize('viewAny', PrazoProva::class);

        $instituicaoId = $this->getInstituicaoId();

        $this->marcarExpirados();

        $prazos = PrazoProva::with([
            'classe',
            'criador',
            'submissoes' => fn ($query) => $query
                ->whereIn('estado', ['aprovado', 'rejeitado'])
                ->with([
                    'professor.user',
                    'disciplina',
                    'classe',
                    'turma.cursoClasseTurno.cursoClasse.classe',
                ]),
        ])
            ->where('instituicao_id', $instituicaoId)
            ->when(
                $request->status && $request->status !== 'todos',
                fn ($q) => $q->where('status', $request->status)
            )
            ->when(
                $request->periodo,
                fn ($q) => $q->where('periodo', $request->periodo)
            )
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        $progresso = $this->calcularProgresso($prazos->getCollection());

        $prazos->through(
            fn ($prazo) => $this->formatarPrazoParaLista($prazo, $progresso)
        );

        return Inertia::render('tenant/diretor/prazos/lista', [
            'prazos' => $prazos,
            'filters' => $request->only(['status', 'periodo']),
            'periodos' => $this->periodosOptions(),
        ]);
    }

    private function formatarSubmissaoParaLista(
        SubmissaoProva $sub,
        ?Disciplina $disciplinaFiltrada = null,
        array $disciplinas = []
    ): array {
        $prazo = $sub->prazo;
        $disciplina = $sub->disciplina ?? $prazo?->disciplina;

        if ($disciplina) {
            $disciplinas = [$disciplina->nome];
        }

        if (! $disciplina && $prazo && $disciplinaFiltrada) {
            $disciplina = $disciplinaFiltrada;
        }

        if ($disciplinas === [] && $disciplinaFiltrada) {
            $disciplinas = [$disciplinaFiltrada->nome];
        }

        return [
            'id' => $sub->id,
            'prazo_id' => $prazo?->id,
            'prazo_titulo' => $prazo?->titulo_apresentacao,
            'disciplina' => $disciplina?->only(['id', 'nome', 'sigla']),
            'disciplinas' => $disciplinas,
            'classe' => ($prazo?->classe ?? $sub->turma?->cursoClasseTurno?->cursoClasse?->classe)
                ?->only(['id', 'nome']),
            'professor_nome' => $sub->professor?->user?->nome ?? 'Sem nome',
            'turma_nome' => $sub->turma?->nome ?? '—',
            'versao' => $sub->versao,
            'estado' => $sub->estado,
            'estado_label' => $sub->estado_label,
            'badge_class' => $sub->estado_badge_class,
            'data_submissao' => $sub->data_submissao?->format('d/m/Y H:i'),
            'comentario' => $sub->comentario_professor,
            'parecer' => $sub->parecer_diretor,
            'urls' => [
                'ver_prazo' => $prazo
                    ? route('tenant.dashboard.diretor.prazos.show', $prazo->id)
                    : null,
            ],
            'can' => [
                'avaliar' => $sub->estado === 'pendente'
                    && auth()->user()->can('avaliar', $sub),
            ],
        ];
    }

    // ============================================================
    // CRIAÇÃO
    // ============================================================

    public function create()
    {
        $this->authorize('create', PrazoProva::class);

        return Inertia::render('tenant/diretor/prazos/create', [
            'disciplinas' => Disciplina::orderBy('nome')->get(['id', 'nome', 'sigla']),
            'classes' => Classe::orderBy('nome')->get(['id', 'nome', 'nivel_ensino']),
            'periodos' => $this->periodosOptions(),
        ]);
    }

    public function store(Request $request, TenantAuditLogger $auditLogger)
    {
        Log::info('store() iniciado', [
            'raw_input' => $request->all(),
            'todas_disciplinas' => $request->boolean('todas_disciplinas'),
            'todas_classes' => $request->boolean('todas_classes'),
            'user_id' => auth()->id(),
        ]);

        $this->authorize('create', PrazoProva::class);

        $instituicaoId = $this->getInstituicaoId();

        // ── 1. Validar os campos apresentados no formulário ───
        try {
            $validated = $request->validate([
                'periodo' => ['required', 'string', Rule::in(PeriodoProva::valores())],
                'hora_inicio' => 'required|date_format:H:i',
                'hora_limite' => 'required|date_format:H:i',
                'observacoes' => 'required|string',
            ], [
                'periodo.required' => 'Selecione um período.',
            ]);
        } catch (ValidationException $e) {
            Log::warning('store() — FALHOU validação', [
                'errors' => $e->errors(),
            ]);
            throw $e;   // deixa o Inertia mostrar os erros no form
        }

        if ($validated['hora_limite'] <= $validated['hora_inicio']) {
            throw ValidationException::withMessages([
                'hora_limite' => 'A hora limite deve ser posterior à hora de início.',
            ]);
        }

        $periodo = $validated['periodo'];
        /** @var User $actor */
        $actor = $request->user();

        $ano = AnoLectivo::activo();
        if (! $ano) {
            Log::warning('store() — FALHOU sem ano lectivo activo');

            return back()->with('error', 'Nenhum ano letivo ativo.')->withInput();
        }

        $temDisciplinasNoCiclo = DB::table('classe_turno_disciplina as ctd')
            ->join('curso_classe_turno as cct', 'ctd.curso_classe_turno_id', '=', 'cct.id')
            ->join('curso_classe as cc', 'cct.curso_classe_id', '=', 'cc.id')
            ->join('classes as c', 'cc.classe_id', '=', 'c.id')
            ->whereIn('c.ordem', [10, 11, 12, 13])
            ->where('ctd.ano_lectivo_id', $ano->id)
            ->exists();

        if (! $temDisciplinasNoCiclo) {
            return back()->with('error', 'Não existem disciplinas configuradas para as classes 10.ª a 13.ª neste ano letivo.');
        }

        Log::info('store() — validação OK', [
            'periodo' => $periodo,
        ]);

        // ── 4. Ano lectivo ────────────────────────────────────
        Log::info('store() — ano lectivo OK', ['ano' => $ano->nome]);

        // ── 5. Criar prazos ───────────────────────────────────
        try {
            $prazosCriados = DB::transaction(function () use (
                $periodo,
                $validated,
                $ano,
                $instituicaoId,
                $request,
                $actor,
                $auditLogger,
            ) {
                $prazos = [];
                $dataInicio = now()->setTimeFromTimeString($validated['hora_inicio']);
                if ($dataInicio->lt(now()->startOfMinute())) {
                    $dataInicio->addDay();
                }
                $dataLimite = $dataInicio->copy()
                    ->addDays(7)
                    ->setTimeFromTimeString($validated['hora_limite']);

                $prazo = PrazoProva::create([
                    'instituicao_id' => $instituicaoId,
                    'tipo_prova' => 'Prova-Trimestral',
                    'disciplina_id' => null,
                    'classe_id' => null,
                    'periodo' => $periodo,
                    'data_inicio' => $dataInicio,
                    'data_limite' => $dataLimite,
                    'observacoes' => $validated['observacoes'],
                    'ano_letivo' => $ano->nome,
                    'criado_por' => auth()->id(),
                    'status' => 'aberto',
                    'permite_reenvio' => false,
                ]);
                $prazos[] = $prazo;
                $auditLogger->record(
                    $request,
                    $actor,
                    AuditEvent::ACTION_EXAM_DEADLINE_CREATED,
                    $prazo,
                    "{$prazo->tipo_prova} — {$prazo->periodo}",
                    [
                        'periodo' => ['before' => null, 'after' => $prazo->periodo],
                        'data_inicio' => ['before' => null, 'after' => $prazo->data_inicio->toIso8601String()],
                        'data_limite' => ['before' => null, 'after' => $prazo->data_limite->toIso8601String()],
                        'status' => ['before' => null, 'after' => $prazo->status],
                    ],
                );

                return $prazos;
            });

            Log::info('store() — BD transaction OK', [
                'quantidade' => count($prazosCriados),
                'ids' => array_map(fn ($p) => $p->id, $prazosCriados),
            ]);

            // ── 6. Notificação consolidada ───────────────────
            try {
                $this->notificacaoService->notificarProfessoresConsolidado(
                    $prazosCriados,
                    PrazoProvaNotificacao::TIPO_CRIADO
                );
                Log::info('store() — notificação enviada');
            } catch (\Throwable $e) {
                Log::warning('store() — notificação FALHOU (prazos criados)', [
                    'error' => $e->getMessage(),
                ]);
                // não aborta — prazo já foi criado
            }
            // ── 7. Redirect ──────────────────────────────────────
            Log::info('store() — redirect a executar', [
                'route' => 'lista',
                'count' => count($prazosCriados),
            ]);

            // ⚠️ Redirect FORA do try original — se falhar, prazos ficam criados
            try {
                return redirect()
                    ->route('tenant.dashboard.diretor.prazos.lista')
                    ->with('success', 'Prazo criado com sucesso para todas as disciplinas das classes 10.ª a 13.ª.');
            } catch (\Throwable $e) {
                // Prazos JÁ foram criados — não enganar o utilizador
                Log::error('store() — prazos criados mas redirect falhou', [
                    'error' => $e->getMessage(),
                    'count' => count($prazosCriados),
                    'ids' => array_map(fn ($p) => $p->id, $prazosCriados),
                ]);

                return redirect()
                    ->route('tenant.dashboard.diretor.prazos.index')
                    ->with('success', 'Prazo criado com sucesso! (mas não foi possível redirecionar para a lista)');
            }

            return redirect()
                ->route('tenant.dashboard.diretor.prazos.lista')
                ->with('success', 'Prazo criado com sucesso para todas as disciplinas das classes 10.ª a 13.ª.');

        } catch (\Throwable $e) {
            Log::error('store() — ERRO ao criar prazos', [
                'error' => $e->getMessage(),
                'class' => get_class($e),
                'file' => $e->getFile().':'.$e->getLine(),
                'instituicao_id' => $instituicaoId,
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->with('error', 'Erro ao criar prazos. Nenhum foi criado.')
                ->withInput();
        }
    }

    // ============================================================
    // EDIÇÃO
    // ============================================================

    public function edit(PrazoProva $prazo)
    {
        $this->authorize('update', $prazo);

        return Inertia::render('tenant/diretor/prazos/edit', [
            'prazo' => [
                'id' => $prazo->id,
                'titulo' => $prazo->titulo,
                'tipo_prova' => $prazo->tipo_prova,
                'disciplina_id' => $prazo->disciplina_id,
                'classe_id' => $prazo->classe_id,
                'data_inicio' => $prazo->data_inicio->format('Y-m-d\TH:i'),
                'data_limite' => $prazo->data_limite->format('Y-m-d\TH:i'),
                'periodo' => $prazo->periodo,
                'observacoes' => $prazo->observacoes,
                'permite_reenvio' => (bool) $prazo->permite_reenvio,
            ],
            'disciplinas' => Disciplina::orderBy('nome')->get(['id', 'nome', 'sigla']),
            'classes' => Classe::orderBy('nome')->get(['id', 'nome', 'nivel_ensino']),
            'periodos' => $this->periodosOptions(),
        ]);
    }

    public function update(Request $request, PrazoProva $prazo, TenantAuditLogger $auditLogger)
    {
        $this->authorize('update', $prazo);

        $validated = $request->validate([
            'disciplina_id' => ['nullable', 'uuid', Rule::exists(Disciplina::class, 'id')],
            'classe_id' => 'nullable|uuid|exists:classes,id',
            'tipo_prova' => 'required|in:Prova-Trimestral,Exame-especial,Recurso',
            'titulo' => 'nullable|string|max:255',
            'observacoes' => 'nullable|string',
            'data_inicio' => 'required|date|before:data_limite',
            'data_limite' => 'required|date|after:now',
            'periodo' => ['required', 'string', Rule::in(PeriodoProva::valores())],
            'permite_reenvio' => 'boolean',
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $before = $prazo->only([
            'disciplina_id',
            'classe_id',
            'tipo_prova',
            'data_inicio',
            'data_limite',
            'periodo',
            'permite_reenvio',
        ]);

        DB::transaction(function () use ($request, $actor, $prazo, $validated, $before, $auditLogger): void {
            $prazo->update($validated);
            $auditLogger->record(
                $request,
                $actor,
                AuditEvent::ACTION_EXAM_DEADLINE_UPDATED,
                $prazo,
                "{$prazo->tipo_prova} — {$prazo->periodo}",
                [
                    'prazo' => [
                        'before' => $before,
                        'after' => $prazo->only(array_keys($before)),
                    ],
                ],
            );
        });

        return redirect()
            ->route('tenant.dashboard.diretor.prazos.show', $prazo)
            ->with('success', 'Prazo atualizado com sucesso.');
    }

    // ============================================================
    // DETALHES E STATUS
    // ============================================================

    public function show(PrazoProva $prazo)
    {
        $this->authorize('view', $prazo);

        $this->marcarExpirados();

        $submissoes = $this->provaService->getSubmissoesParaIndex($prazo, auth()->user());

        $justificativas = JustificativaNaoSubmissao::where('prazo_prova_id', $prazo->id)
            ->with(['professor.user', 'avaliador', 'turma'])
            ->get()
            ->map(fn ($just) => [
                'id' => $just->id,
                'professor' => $just->professor?->user?->nome ?? 'N/A',
                'turma_nome' => $just->turma?->nome ?? '—',
                'motivo' => $just->motivo,
                'data' => $just->data_justificativa?->format('d/m/Y H:i'),
                'status' => $just->status,
                'status_label' => $just->status_label,
                'avaliador' => $just->avaliador?->nome,
                'data_avaliacao' => $just->data_avaliacao?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('tenant/diretor/prazos/show', [
            'prazo' => $this->formatarPrazoParaDetalhe($prazo),
            'submissoes' => $submissoes,
            'justificativas' => $justificativas,
        ]);
    }

    public function status(PrazoProva $prazo)
    {
        $this->authorize('view', $prazo);

        $professores = $this->buscarProfessores($prazo);

        $submissoes = SubmissaoProva::where('prazo_prova_id', $prazo->id)
            ->where('estado', '!=', 'substituido')
            ->with(['disciplina', 'classe'])
            ->get()
            ->groupBy(fn ($s) => $s->professor_id.'|'.$s->turma_id)
            ->map(fn ($group) => $group->sortByDesc('versao')->first());

        $justificativas = JustificativaNaoSubmissao::where('prazo_prova_id', $prazo->id)
            ->with('avaliador')
            ->get()
            ->groupBy(fn ($j) => $j->professor_id.'|'.$j->turma_id)
            ->map(fn ($group) => $group->first());

        $status = collect();

        foreach ($professores as $professor) {
            $turmas = $this->getTurmasDoProfessorParaPrazo($prazo, $professor);

            if ($turmas->isEmpty()) {
                $status->push([
                    'professor_id' => $professor->id,
                    'professor_nome' => $professor->user?->nome ?? 'Sem nome',
                    'turma_id' => null,
                    'turma_nome' => '—',
                    'classe_nome' => $prazo->classe?->nome,
                    'disciplinas' => $prazo->disciplina?->nome ? [$prazo->disciplina->nome] : [],
                    'submeteu' => false,
                    'versao' => null,
                    'estado' => null,
                    'estado_label' => null,
                    'badge_class' => null,
                    'data_submissao' => null,
                    'submissao_id' => null,
                    'pode_avaliar' => false,
                    'justificativa' => null,
                ]);

                continue;
            }

            foreach ($turmas as $turma) {
                $key = $professor->id.'|'.$turma->id;
                $submissao = $submissoes->get($key);
                $justificativa = $justificativas->get($key);

                $status->push([
                    'professor_id' => $professor->id,
                    'professor_nome' => $professor->user?->nome ?? 'Sem nome',
                    'turma_id' => $turma->id,
                    'turma_nome' => $turma->nome,
                    'classe_nome' => $prazo->classe?->nome ?? $turma->classe_nome,
                    'disciplinas' => $submissao?->disciplina?->nome
                        ? [$submissao->disciplina->nome]
                        : $turma->disciplinas,
                    'submeteu' => ! is_null($submissao),
                    'versao' => $submissao?->versao,
                    'estado' => $submissao?->estado,
                    'estado_label' => $submissao?->estado_label,
                    'badge_class' => $submissao?->estado_badge_class,
                    'data_submissao' => $submissao?->data_submissao?->format('d/m/Y H:i'),
                    'submissao_id' => $submissao?->id,
                    'pode_avaliar' => $submissao && auth()->user()->can('avaliar', $submissao),
                    'justificativa' => $justificativa ? [
                        'id' => $justificativa->id,
                        'motivo' => $justificativa->motivo,
                        'status' => $justificativa->status,
                        'status_label' => $justificativa->status_label,
                        'parecer_diretor' => $justificativa->parecer_diretor,
                        'data_justificativa' => $justificativa->data_justificativa?->format('d/m/Y H:i'),
                        'data_avaliacao' => $justificativa->data_avaliacao?->format('d/m/Y H:i'),
                        'avaliador' => $justificativa->avaliador?->nome,
                    ] : null,
                ]);
            }
        }

        $status = $status
            ->sortBy([
                fn ($a, $b) => $a['submeteu'] <=> $b['submeteu'],
                fn ($a, $b) => strcmp($a['professor_nome'], $b['professor_nome']),
                fn ($a, $b) => strcmp((string) $a['turma_nome'], (string) $b['turma_nome']),
            ])
            ->values();

        return Inertia::render('tenant/diretor/prazos/status', [
            'prazo' => [
                'id' => $prazo->id,
                'titulo' => $prazo->titulo_apresentacao,
                'titulo_original' => $prazo->titulo,
                'disciplina' => $prazo->disciplina?->only(['id', 'nome', 'sigla']),
                'classe' => $prazo->classe?->only(['id', 'nome']),
                'data_limite' => $prazo->data_limite->format('d/m/Y H:i'),
                'status' => $prazo->status,
                'status_label' => $prazo->status_label,
                'badge_class' => $prazo->status_badge_class,
            ],
            'professores' => $status,
        ]);
    }

    private function getTurmasDoProfessorParaPrazo(PrazoProva $prazo, Professor $professor): Collection
    {
        $query = DB::table('turma_disciplina_professor')
            ->join('classe_turno_disciplina', 'turma_disciplina_professor.classe_turno_disciplina_id', '=', 'classe_turno_disciplina.id')
            ->join('turmas', 'classe_turno_disciplina.curso_classe_turno_id', '=', 'turmas.curso_classe_turno_id')
            ->join('curso_classe_turno', 'turmas.curso_classe_turno_id', '=', 'curso_classe_turno.id')
            ->join('curso_classe', 'curso_classe_turno.curso_classe_id', '=', 'curso_classe.id')
            ->join('classes', 'curso_classe.classe_id', '=', 'classes.id')
            ->where('turma_disciplina_professor.professor_id', $professor->id);

        if ($prazo->disciplina_id) {
            $query->where('classe_turno_disciplina.disciplina_id', $prazo->disciplina_id);
        }

        if ($prazo->classe_id) {
            $query->where('curso_classe.classe_id', $prazo->classe_id);
        } elseif (is_null($prazo->disciplina_id)) {
            $query->whereIn('classes.ordem', [10, 11, 12, 13]);
        }

        return $query
            ->select(
                'turmas.id',
                'turmas.nome',
                'classes.id as classe_id',
                'classes.nome as classe_nome',
                'classe_turno_disciplina.disciplina_id'
            )
            ->distinct()
            ->orderBy('turmas.nome')
            ->get()
            ->pipe(function (Collection $atribuicoes): Collection {
                $nomesDisciplinas = Disciplina::query()
                    ->whereIn('id', $atribuicoes->pluck('disciplina_id')->unique())
                    ->pluck('nome', 'id');

                return $atribuicoes
                    ->groupBy('id')
                    ->map(fn (Collection $atribuicoesTurma): object => (object) [
                        'id' => $atribuicoesTurma->first()->id,
                        'nome' => $atribuicoesTurma->first()->nome,
                        'classe_id' => $atribuicoesTurma->first()->classe_id,
                        'classe_nome' => $atribuicoesTurma->first()->classe_nome,
                        'disciplinas' => $atribuicoesTurma
                            ->pluck('disciplina_id')
                            ->map(fn ($disciplinaId) => $nomesDisciplinas->get($disciplinaId))
                            ->filter()
                            ->unique()
                            ->sort()
                            ->values()
                            ->all(),
                    ])
                    ->values();
            });
    }

    // ============================================================
    // ACÇÕES
    // ============================================================

    public function prorrogar(Request $request, PrazoProva $prazo, TenantAuditLogger $auditLogger)
    {
        $this->authorize('update', $prazo);

        $request->validate([
            'nova_data_limite' => 'required|date|after:'.$prazo->data_limite,
        ]);

        try {
            $novaData = Carbon::parse($request->input('nova_data_limite'));
            /** @var User $actor */
            $actor = $request->user();
            $dataLimiteAnterior = $prazo->data_limite;
            DB::transaction(function () use ($request, $actor, $prazo, $novaData, $dataLimiteAnterior, $auditLogger): void {
                $this->provaService->prorrogarPrazo($prazo, $novaData);
                $auditLogger->record(
                    $request,
                    $actor,
                    AuditEvent::ACTION_EXAM_DEADLINE_EXTENDED,
                    $prazo,
                    "{$prazo->tipo_prova} — {$prazo->periodo}",
                    [
                        'data_limite' => [
                            'before' => $dataLimiteAnterior->toIso8601String(),
                            'after' => $prazo->data_limite->toIso8601String(),
                        ],
                    ],
                );
            });

            $prazo->refresh()->load(['disciplina', 'classe']);
            $this->notificacaoService->notificarProfessores(
                $prazo,
                PrazoProvaNotificacao::TIPO_PRORROGADO
            );

            return back()->with('success', 'Prazo prorrogado com sucesso.');
        } catch (\Exception $e) {
            Log::error('Falha ao prorrogar prazo', [
                'prazo_id' => $prazo->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Erro ao prorrogar: '.$e->getMessage());
        }
    }

    public function fechar(Request $request, PrazoProva $prazo, TenantAuditLogger $auditLogger)
    {
        $this->authorize('update', $prazo);

        /** @var User $actor */
        $actor = $request->user();
        $estadoAnterior = $prazo->status;
        DB::transaction(function () use ($request, $actor, $prazo, $estadoAnterior, $auditLogger): void {
            $this->provaService->fecharPrazo($prazo);
            $auditLogger->record(
                $request,
                $actor,
                AuditEvent::ACTION_EXAM_DEADLINE_CLOSED,
                $prazo,
                "{$prazo->tipo_prova} — {$prazo->periodo}",
                ['status' => ['before' => $estadoAnterior, 'after' => $prazo->status]],
            );
        });

        $prazo->refresh()->load(['disciplina', 'classe']);
        $this->notificacaoService->notificarProfessores(
            $prazo,
            PrazoProvaNotificacao::TIPO_FECHADO
        );

        return back()->with('success', 'Prazo encerrado manualmente.');
    }

    public function avaliar(Request $request, JustificativaNaoSubmissao $justificativa, TenantAuditLogger $auditLogger)
    {
        $justificativa->load('prazo');
        $this->authorize('update', $justificativa->prazo);

        $request->validate([
            'status' => 'required|in:aceita,recusada',
            'motivo' => 'nullable|string|max:500',
            'dias_prazo_extra' => 'nullable|integer|min:1|max:30',
        ]);

        $updateData = [
            'status' => $request->status,
            'avaliado_por' => auth()->id(),
            'data_avaliacao' => now(),
            'parecer_diretor' => $request->motivo,
        ];

        if ($request->status === 'aceita') {
            $dias = $request->input('dias_prazo_extra', self::DIAS_PRAZO_EXTRA);
            $updateData['prazo_prorrogado_ate'] = now()->addDays($dias);
        } else {
            $updateData['prazo_prorrogado_ate'] = null;
        }

        /** @var User $actor */
        $actor = $request->user();
        $statusAnterior = $justificativa->status;
        $prazoExtraAnterior = $justificativa->prazo_prorrogado_ate;
        DB::transaction(function () use (
            $request,
            $actor,
            $justificativa,
            $updateData,
            $statusAnterior,
            $prazoExtraAnterior,
            $auditLogger,
        ): void {
            $justificativa->update($updateData);
            $auditLogger->record(
                $request,
                $actor,
                AuditEvent::ACTION_EXAM_JUSTIFICATION_EVALUATED,
                $justificativa,
                'Justificativa de não submissão',
                [
                    'status' => ['before' => $statusAnterior, 'after' => $justificativa->status],
                    'prazo_prorrogado_ate' => [
                        'before' => $prazoExtraAnterior?->toIso8601String(),
                        'after' => $justificativa->prazo_prorrogado_ate?->toIso8601String(),
                    ],
                ],
            );
        });

        $professor = $justificativa->professor?->user;
        if ($professor) {
            $professor->notify(new JustificativaAvaliadaNotificacao($justificativa->fresh()));
        }

        Log::info('Justificativa avaliada', [
            'justificativa_id' => $justificativa->id,
            'status' => $request->status,
            'prazo_extra_ate' => $updateData['prazo_prorrogado_ate'] ?? null,
            'avaliado_por' => auth()->id(),
        ]);

        if ($request->status === 'aceita') {
            $ate = $updateData['prazo_prorrogado_ate']->format('d/m/Y H:i');
            $msg = "Justificativa aceite. Professor tem até {$ate} para submeter.";
        } else {
            $msg = 'Justificativa recusada.';
        }

        return redirect()->back()->with('success', $msg);
    }

    // ============================================================
    // AUXILIARES
    // ============================================================

    private function calcularProgresso(Collection $prazos): array
    {
        if ($prazos->isEmpty()) {
            return ['submetidas' => [], 'esperado' => []];
        }

        $submetidas = SubmissaoProva::query()
            ->whereIn('prazo_prova_id', $prazos->pluck('id'))
            ->where('estado', '!=', 'substituido')
            ->select(
                'prazo_prova_id',
                DB::raw('COUNT(DISTINCT professor_id, turma_id) as total')
            )
            ->groupBy('prazo_prova_id')
            ->pluck('total', 'prazo_prova_id')
            ->all();

        $prazosEspecificos = $prazos->reject(
            fn ($prazo) => is_null($prazo->disciplina_id) && is_null($prazo->classe_id)
        );

        $chaves = $prazosEspecificos
            ->map(fn ($p) => $p->disciplina_id.'|'.$p->classe_id)
            ->unique()
            ->values();

        $esperado = [];
        if ($chaves->isNotEmpty()) {
            $esperado = DB::table('turma_disciplina_professor as tdp')
                ->join('classe_turno_disciplina as ctd', 'tdp.classe_turno_disciplina_id', '=', 'ctd.id')
                ->join('curso_classe_turno as cct', 'ctd.curso_classe_turno_id', '=', 'cct.id')
                ->join('curso_classe as cc', 'cct.curso_classe_id', '=', 'cc.id')
                ->join('turmas as t', 't.curso_classe_turno_id', '=', 'cct.id')
                ->where(function ($q) use ($chaves) {
                    foreach ($chaves as $chave) {
                        [$disciplinaId, $classeId] = explode('|', $chave);
                        $q->orWhere(function ($sub) use ($disciplinaId, $classeId) {
                            $sub->where('ctd.disciplina_id', $disciplinaId)
                                ->where('cc.classe_id', $classeId);
                        });
                    }
                })
                ->select(
                    'ctd.disciplina_id',
                    'cc.classe_id',
                    DB::raw('COUNT(DISTINCT tdp.professor_id, t.id) as total')
                )
                ->groupBy('ctd.disciplina_id', 'cc.classe_id')
                ->get()
                ->keyBy(fn ($r) => $r->disciplina_id.'|'.$r->classe_id)
                ->map(fn ($r) => (int) $r->total)
                ->all();
        }

        if ($prazos->contains(fn ($prazo) => is_null($prazo->disciplina_id) && is_null($prazo->classe_id))) {
            $esperado['|'] = (int) DB::table('turma_disciplina_professor as tdp')
                ->join('classe_turno_disciplina as ctd', 'tdp.classe_turno_disciplina_id', '=', 'ctd.id')
                ->join('curso_classe_turno as cct', 'ctd.curso_classe_turno_id', '=', 'cct.id')
                ->join('curso_classe as cc', 'cct.curso_classe_id', '=', 'cc.id')
                ->join('classes as c', 'cc.classe_id', '=', 'c.id')
                ->join('turmas as t', 't.curso_classe_turno_id', '=', 'cct.id')
                ->join('professores as p', 'tdp.professor_id', '=', 'p.id')
                ->join('users as u', 'p.user_id', '=', 'u.id')
                ->where('u.instituicao_id', $this->getInstituicaoId())
                ->whereIn('c.ordem', [10, 11, 12, 13])
                ->selectRaw('COUNT(DISTINCT tdp.professor_id, t.id) as total')
                ->value('total');
        }

        return [
            'submetidas' => array_map('intval', $submetidas),
            'esperado' => $esperado,
        ];
    }

    private function formatarPrazoParaLista(PrazoProva $prazo, array $progresso = []): array
    {
        $submetidas = $progresso['submetidas'][$prazo->id] ?? 0;
        $esperado = $progresso['esperado'][$prazo->disciplina_id.'|'.$prazo->classe_id] ?? 0;
        $completo = $esperado > 0 && $submetidas >= $esperado;
        $emCurso = $submetidas > 0 && ! $completo;
        $disciplinasPorSubmissao = $this->mapearDisciplinasPorSubmissao($prazo->submissoes);

        return [
            'id' => $prazo->id,
            'titulo' => $prazo->titulo_apresentacao,
            'observacoes' => $prazo->observacoes,
            'tipo_prova' => $prazo->tipo_prova,
            'abrangencia' => is_null($prazo->disciplina_id) && is_null($prazo->classe_id)
                ? 'Todas as disciplinas · Classes 10.ª a 13.ª'
                : null,
            'classe' => $prazo->classe?->only(['id', 'nome']),
            'data_limite' => $prazo->data_limite->format('d/m/Y H:i'),
            'data_inicio' => $prazo->data_inicio->format('d/m/Y H:i'),
            'status' => $prazo->status,
            'status_label' => $prazo->status_label,
            'badge_class' => $prazo->status_badge_class,
            'ano_letivo' => $prazo->ano_letivo,
            'periodo' => $prazo->periodo,
            'criado_por' => $prazo->criador?->nome ?? 'N/A',
            'total_submissoes' => $submetidas,
            'total_submetidas' => $submetidas,
            'total_esperado' => $esperado,
            'submissoes_avaliadas' => $prazo->submissoes
                ->map(fn (SubmissaoProva $submissao) => $this->formatarSubmissaoAvaliada(
                    $submissao,
                    $disciplinasPorSubmissao[$submissao->id] ?? []
                ))
                ->values(),
            'completo' => $completo,
            'em_curso' => $emCurso,
            'can' => [
                'update' => auth()->user()->can('update', $prazo),
                'delete' => auth()->user()->can('delete', $prazo),
            ],
        ];
    }

    private function mapearDisciplinasPorSubmissao(Collection $submissoes): array
    {
        $submissoesSemDisciplina = $submissoes->filter(fn (SubmissaoProva $submissao) => is_null($submissao->disciplina_id)
        );

        if ($submissoesSemDisciplina->isEmpty()) {
            return $submissoes->mapWithKeys(fn (SubmissaoProva $submissao) => [
                $submissao->id => $submissao->disciplina?->nome ? [$submissao->disciplina->nome] : [],
            ])->all();
        }

        $atribuicoes = DB::table('turma_disciplina_professor as tdp')
            ->join('classe_turno_disciplina as ctd', 'tdp.classe_turno_disciplina_id', '=', 'ctd.id')
            ->whereIn('tdp.professor_id', $submissoesSemDisciplina->pluck('professor_id')->unique())
            ->whereIn('tdp.turma_id', $submissoesSemDisciplina->pluck('turma_id')->unique())
            ->select('tdp.professor_id', 'tdp.turma_id', 'ctd.disciplina_id')
            ->distinct()
            ->get();

        $nomesDisciplinas = Disciplina::query()
            ->whereIn('id', $atribuicoes->pluck('disciplina_id')->unique())
            ->pluck('nome', 'id');

        $atribuicoesPorProfessorTurma = $atribuicoes->groupBy(
            fn ($atribuicao) => $atribuicao->professor_id.'|'.$atribuicao->turma_id
        );

        return $submissoes->mapWithKeys(function (SubmissaoProva $submissao) use (
            $atribuicoesPorProfessorTurma,
            $nomesDisciplinas
        ): array {
            if ($submissao->disciplina_id) {
                return [$submissao->id => [$submissao->disciplina?->nome ?? 'Disciplina']];
            }

            $chaveProfessorTurma = $submissao->professor_id.'|'.$submissao->turma_id;

            return [$submissao->id => $atribuicoesPorProfessorTurma
                ->get($chaveProfessorTurma, collect())
                ->map(fn ($atribuicao) => $nomesDisciplinas->get($atribuicao->disciplina_id))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all()];
        })->all();
    }

    /** @param array<int, string> $disciplinas */
    private function formatarSubmissaoAvaliada(SubmissaoProva $submissao, array $disciplinas): array
    {
        $classe = $submissao->classe ?? $submissao->turma?->cursoClasseTurno?->cursoClasse?->classe;

        return [
            'id' => $submissao->id,
            'professor' => $submissao->professor?->user?->nome ?? 'Professor',
            'turma' => $submissao->turma?->nome,
            'classe' => $classe?->nome,
            'disciplinas' => $disciplinas,
            'versao' => $submissao->versao,
            'estado' => $submissao->estado,
            'estado_label' => $submissao->estado_label,
            'data_submissao' => $submissao->data_submissao?->format('d/m/Y H:i'),
            'url_prova' => $submissao->url_prova,
            'url_chave' => $submissao->url_chave,
        ];
    }

    private function formatarPrazoParaDetalhe(PrazoProva $prazo): array
    {
        return [
            'id' => $prazo->id,
            'titulo' => $prazo->titulo_apresentacao,
            'titulo_original' => $prazo->titulo,
            'tipo_prova' => $prazo->tipo_prova,
            'abrangencia' => is_null($prazo->disciplina_id) && is_null($prazo->classe_id)
                ? 'Todas as disciplinas · Classes 10.ª a 13.ª'
                : null,
            'disciplina' => $prazo->disciplina?->only(['id', 'nome', 'sigla']),
            'classe' => $prazo->classe?->only(['id', 'nome']),
            'data_inicio' => $prazo->data_inicio->format('Y-m-d H:i'),
            'data_limite' => $prazo->data_limite->format('Y-m-d H:i'),
            'status' => $prazo->status,
            'status_label' => $prazo->status_label,
            'badge_class' => $prazo->status_badge_class,
            'observacoes' => $prazo->observacoes,
            'permite_reenvio' => $prazo->permite_reenvio,
            'ano_letivo' => $prazo->ano_letivo,
            'periodo' => $prazo->periodo,
            'can' => [
                'update' => auth()->user()->can('update', $prazo),
                'delete' => auth()->user()->can('delete', $prazo),
            ],
        ];
    }

    private function extractIds($input): array
    {
        if (! is_array($input)) {
            return [];
        }

        if (isset($input[0]) && is_array($input[0]) && array_key_exists('value', $input[0])) {
            return array_column($input, 'value');
        }

        return array_values(array_filter($input, fn ($v) => ! empty($v)));
    }

    private function marcarExpirados(): void
    {
        PrazoProva::where('instituicao_id', $this->getInstituicaoId())
            ->where('status', 'aberto')
            ->where('data_limite', '<', now())
            ->update(['status' => 'expirado']);
    }

    private function buscarProfessores(PrazoProva $prazo)
    {
        $instituicaoId = $prazo->instituicao_id;

        $base = Professor::with('user')
            ->whereHas('user', fn ($q) => $q->where('instituicao_id', $instituicaoId));

        return $base
            ->whereExists(function ($query) use ($prazo) {
                $query->select(DB::raw(1))
                    ->from('turma_disciplina_professor')
                    ->join('classe_turno_disciplina', 'turma_disciplina_professor.classe_turno_disciplina_id', '=', 'classe_turno_disciplina.id')
                    ->join('curso_classe_turno', 'classe_turno_disciplina.curso_classe_turno_id', '=', 'curso_classe_turno.id')
                    ->join('curso_classe', 'curso_classe_turno.curso_classe_id', '=', 'curso_classe.id')
                    ->join('classes', 'curso_classe.classe_id', '=', 'classes.id')
                    ->whereColumn('turma_disciplina_professor.professor_id', 'professores.id')
                    ->when($prazo->disciplina_id, fn ($q) => $q->where('classe_turno_disciplina.disciplina_id', $prazo->disciplina_id))
                    ->when($prazo->classe_id, fn ($q) => $q->where('curso_classe.classe_id', $prazo->classe_id))
                    ->when(
                        is_null($prazo->disciplina_id) && is_null($prazo->classe_id),
                        fn ($q) => $q->whereIn('classes.ordem', [10, 11, 12, 13])
                    );
            })
            ->get();
    }
}
