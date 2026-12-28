<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\ArredondamentoHelper;
use App\Http\Controllers\Controller;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\ClasseTurnoDisciplina;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Nota;
use App\Models\Tenant\PautaStatus;
use App\Models\Tenant\SolicitacaoEdicaoPauta;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;
use App\Services\Tenant\NotaService;
use App\Services\Tenant\Pauta\PautaService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class NotaDisciplinaController extends Controller
{
    public function __construct(
        private readonly NotaService $notaService,
        private readonly PautaService $pautaService,
    ) {}

    /**
     * Lista as notas dos alunos de uma turma numa disciplina
     */
    public function index(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        ClasseTurnoDisciplina $classeTurnoDisciplina,
        Request $request
    ) {
        $anoLectivoId = $request->input('ano_lectivo_id') ?? $turma->ano_lectivo_id;

        $tdp = $this->resolveTurmaDisciplinaProfessor($turma, $classeTurnoDisciplina, $anoLectivoId);

        if (! $tdp) {
            return back()->with('warning', 'Ainda não existe uma associação de professor para esta disciplina neste ano lectivo.');
        }

        Gate::authorize('view', $tdp);
        $periodosLancados = $this->notaService->periodosLancados($tdp->id);
        $periodosDisponiveis = $this->notaService->periodosDisponiveis($tdp->id);
        $podeLancarNotas = Auth::guard('tenant')->user()->hasAnyRole(['Director', 'Subdirector'])
            || ! (
                $periodosLancados[1]
                && $periodosLancados[2]
                && $periodosLancados[3]
            );
        $todosDisponiveis = Auth::guard('tenant')->user()->hasAnyRole(['Director', 'Subdirector'])
            || (
                $periodosLancados[1]
                && $periodosLancados[2]
                && $periodosLancados[3]
            );

        // Adicionar antes do map dos alunos
        $pautaStatusIndex = [
            1 => $this->notaService->getPautaStatusSoLeitura($tdp->id, 1),
            2 => $this->notaService->getPautaStatusSoLeitura($tdp->id, 2),
            3 => $this->notaService->getPautaStatusSoLeitura($tdp->id, 3),
        ];

        $turmaAlunos = TurmaAluno::query()
            ->select('turma_aluno.*')
            ->join('alunos', 'alunos.id', '=', 'turma_aluno.aluno_id')
            ->join('inscricoes', 'inscricoes.id', '=', 'alunos.inscricao_id')
            ->join('candidatos', 'candidatos.id', '=', 'inscricoes.candidato_id')
            ->with([
                'aluno.inscricao.candidato:id,nome',
                'notas' => fn ($q) => $q->where('turma_disciplina_professor_id', $tdp->id),
            ])
            ->where('turma_aluno.turma_id', $turma->id)
            ->where('inscricoes.status', '!=', 'cancelado')
            ->where(function ($q) {
                $q->where(function ($q) {
                    $q->where('turma_aluno.situacao', 'activo')
                        ->where('turma_aluno.activo', true);
                })->orWhere('turma_aluno.situacao', 'concluido');
            })
            ->latest('turma_aluno.created_at')
            ->paginate(20, ['*'], 'page_alunos');

        $professorDono = Auth::guard('tenant')->user()->professor?->id === $tdp->professor_id;
        $podeVerRascunho = $professorDono || Auth::guard('tenant')->user()->hasAnyRole(['Director', 'Subdirector']);

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/disciplinas/notas/index', [
            'instituicao' => $instituicao->id,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'turma' => $turma->id,
            'tdp' => $tdp->id,
            'can' => [
                'create' => Auth::guard('tenant')->user()->can('create', [Nota::class, $tdp]),
                'export' => Auth::guard('tenant')->user()->can('export', [Nota::class, $tdp]),
                'overrideLockedPeriods' => Auth::guard('tenant')->user()->hasAnyRole(['Director', 'Subdirector']),
            ],
            'disciplina' => [
                'id' => $classeTurnoDisciplina->id,
                'sigla' => $tdp->classeTurnoDisciplina->disciplina->sigla,
                'nome' => $tdp->classeTurnoDisciplina->disciplina->nome,
            ],
            'alunos' => [
                'data' => $turmaAlunos->getCollection()->map(fn ($ta) => [
                    'turma_aluno_id' => $ta->id,
                    'aluno_id' => $ta->aluno->id,
                    'nome' => $ta->aluno->inscricao?->candidato?->nome,
                    'notas' => $ta->notas
                        ->filter(function ($nota) use ($tdp, $podeVerRascunho) {
                            if ($nota->turma_disciplina_professor_id !== $tdp->id) {
                                return false;
                            }
                            $status = $this->notaService->getPautaStatusSoLeitura($tdp->id, $nota->periodo);
                            $eRascunho = $status === null || $status->status === 'rascunho';
                            if ($eRascunho && ! $podeVerRascunho) {
                                return false;
                            }

                            return true;
                        })
                        ->map(function ($n) use ($pautaStatusIndex) {
                            $status = $pautaStatusIndex[$n->periodo] ?? null;

                            return [
                                ...$this->formatarNota($n),
                                'is_rascunho' => $status === null || $status->status === 'rascunho',
                            ];
                        })
                        ->keyBy('periodo'),
                ])->values(),
                'current_page' => $turmaAlunos->currentPage(),
                'last_page' => $turmaAlunos->lastPage(),
            ],
            'periodos_lancados' => $periodosLancados,
            'periodos_disponiveis' => $periodosDisponiveis,
            'pode_lancar_notas' => $podeLancarNotas,
            'todos_disponiveis' => $todosDisponiveis,
        ]);

    }

    /**
     * Mostra o formulário de lançamento de notas dos alunos de uma turma numa disciplina
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        ClasseTurnoDisciplina $classeTurnoDisciplina,
        Request $request
    ) {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $anoLectivoId = $request->input('ano_lectivo_id') ?? $turma->ano_lectivo_id;

        $tdp = $this->resolveTurmaDisciplinaProfessor($turma, $classeTurnoDisciplina, $anoLectivoId);

        if (! $tdp) {
            return back()->with('warning', 'Ainda não existe uma associação de professor para esta disciplina neste ano lectivo.');
        }

        Gate::authorize('view', $tdp);
        Gate::authorize('create', [Nota::class, $tdp]);

        $isDirecao = $user->hasAnyRole(['Director', 'Subdirector']);

        $periodosLancados = $this->notaService->periodosLancados($tdp->id);
        $periodosDisponiveis = $this->notaService->periodosDisponiveis($tdp->id);
        $todosPeriodosLancados = $periodosLancados[1] && $periodosLancados[2] && $periodosLancados[3];

        $podeLancarNotas = $isDirecao || ! $todosPeriodosLancados;
        $todosDisponiveis = $isDirecao || $todosPeriodosLancados;

        $pautaStatus = collect([1, 2, 3])
            ->mapWithKeys(fn ($periodo) => [$periodo => $this->notaService->getPautaStatus($tdp->id, $periodo)]);

        $dentroDoPrazo = collect([1, 2, 3])
            ->mapWithKeys(fn ($periodo) => [$periodo => $this->notaService->dentroDoPrazo($instituicao->id, $periodo)]);

        $autorizacaoAte = collect([1, 2, 3])->mapWithKeys(function ($periodo) use ($tdp) {
            $prazo = SolicitacaoEdicaoPauta::where('turma_disciplina_professor_id', $tdp->id)
                ->where('periodo', $periodo)
                ->where('status', 'aprovada')
                ->whereNull('usada_em')
                ->where('prazo_edicao_ate', '>', now())
                ->value('prazo_edicao_ate');

            return [$periodo => $prazo?->toISOString()];
        });

        $temSolicitacaoPendente = collect([1, 2, 3])->mapWithKeys(fn ($periodo) => [
            $periodo => SolicitacaoEdicaoPauta::where('turma_disciplina_professor_id', $tdp->id)
                ->where('periodo', $periodo)
                ->where('status', 'pendente')
                ->exists(),
        ]);

        $turmaAlunos = TurmaAluno::query()
            ->select('turma_aluno.*')
            ->join('alunos', 'alunos.id', '=', 'turma_aluno.aluno_id')
            ->join('inscricoes', 'inscricoes.id', '=', 'alunos.inscricao_id')
            ->join('candidatos', 'candidatos.id', '=', 'inscricoes.candidato_id')
            ->with([
                'aluno.inscricao.candidato:id,nome',
                'notas' => fn ($q) => $q->where('turma_disciplina_professor_id', $tdp->id),
            ])
            ->where('turma_aluno.turma_id', $turma->id)
            ->where('inscricoes.status', '!=', 'cancelado')
            ->where(function ($q) {
                $q->where(function ($q) {
                    $q->where('turma_aluno.situacao', 'activo')
                        ->where('turma_aluno.activo', true);
                })->orWhere('turma_aluno.situacao', 'concluido');
            })
            ->orderBy('candidatos.nome')
            ->orderBy('turma_aluno.id')
            ->paginate(20, ['*'], 'page_alunos');

        $alunosMapeados = $turmaAlunos->getCollection()->map(fn ($ta) => [
            'turma_aluno_id' => $ta->id,
            'aluno_id' => $ta->aluno->id,
            'nome' => $ta->aluno->inscricao?->candidato?->nome,
            'notas' => $ta->notas
                ->map(fn ($n) => [
                    ...$this->formatarNota($n),
                    'is_rascunho' => ($pautaStatus[$n->periodo]->status ?? 'rascunho') === 'rascunho',
                ])
                ->keyBy('periodo'),
        ]);

        $permissions = [
            'curso' => [
                'view' => $user->can('view', $cursoTutelado),
            ],
            'classe' => [
                'view' => $user->can('view', $cursoClasse),
            ],
            'turno' => [
                'view' => $user->can('view', $cursoClasseTurno),
            ],
            'turma' => [
                'view' => $user->can('view', $turma),
            ],
            'notas' => [
                'create' => $user->can('create', [Nota::class, $tdp]),
                'overrideLockedPeriods' => $isDirecao,
                'finalizar' => $user->can('pautas.finalizar'),
                'solicitarEdicao' => ! $isDirecao && $user->can('pautas.solicitarEdicao'),
                'exportar' => $user->can('export', [Nota::class, $tdp]),
            ],
        ];
        $tdp->load(['classeTurnoDisciplina.disciplina' => fn ($q) => $q->withTrashed()]);

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/disciplinas/notas/create', [
            'instituicao' => [
                'id' => $instituicao->id,
            ],
            'cursoTutelado' => [
                'id' => $cursoTutelado->id,
                'nome' => $cursoTutelado->instituicaoCurso->curso->nome,
            ],
            'cursoClasse' => [
                'id' => $cursoClasse->id,
                'nome' => $cursoClasse->classe->nome,
            ],
            'cursoClasseTurno' => [
                'id' => $cursoClasseTurno->id,
                'nome' => $cursoClasseTurno->turno->nome,
            ],
            'turma' => [
                'id' => $turma->id,
                'nome' => $turma->nome,
            ],
            'classeTurnoDisciplina' => [
                'id' => $classeTurnoDisciplina->id,
                'nome' => $classeTurnoDisciplina->disciplina?->nome ?? 'Disciplina arquivada',
            ],
            'can' => $permissions,
            'data' => [
                'tdp_id' => $tdp->id,
                'disciplina' => [
                    'id' => $classeTurnoDisciplina->id,
                    'nome' => $tdp->classeTurnoDisciplina->disciplina?->nome ?? 'Disciplina arquivada',
                    'sigla' => $tdp->classeTurnoDisciplina->disciplina?->sigla ?? '—',
                ],
                'alunos' => [
                    'data' => $alunosMapeados,
                    'current_page' => $turmaAlunos->currentPage(),
                    'last_page' => $turmaAlunos->lastPage(),
                    'from' => $turmaAlunos->firstItem(),
                ],
                'periodos_lancados' => $periodosLancados,
                'periodos_disponiveis' => $periodosDisponiveis,
                'pode_lancar_notas' => $podeLancarNotas,
                'todos_disponiveis' => $todosDisponiveis,
                'pauta_status' => $pautaStatus,
                'dentro_do_prazo' => $dentroDoPrazo,
                'autorizacao_ate' => $autorizacaoAte,
                'tem_solicitacao_pendente' => $temSolicitacaoPendente,
            ],
        ]);
    }

    /**
     * Salva as notas dos alunos de uma turma numa disciplina
     */
    public function store(
        Request $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        string $classeTurnoDisciplinaId,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'tdp_id' => 'required|exists:turma_disciplina_professor,id',
            'periodo' => 'required|integer|in:1,2,3,4',
            'notas' => 'required|array',
            'notas.*.mac' => 'nullable|numeric|min:0|max:20',
            'notas.*.npp' => 'nullable|numeric|min:0|max:20',
            'notas.*.npt' => 'nullable|numeric|min:0|max:20',
            'notas.*.faltas' => 'nullable|integer|min:0',
            'notas.*.nota_recurso' => 'nullable|numeric|min:0|max:20',
        ]);

        $tdp = TurmaDisciplinaProfessor::findOrFail($validated['tdp_id']);

        $periodo = (int) $validated['periodo'];

        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $isDirector = $user->hasAnyRole(['Director', 'Subdirector']);

        Gate::authorize('view', $tdp);

        Gate::authorize('create', [Nota::class, $tdp]);

        if (! $this->notaService->periodoPodeSerLancado($tdp->id, $periodo)) {
            throw ValidationException::withMessages([
                'periodo' => 'Primeiro lança o trimestre anterior para continuar.',
            ]);
        }

        // USAR $instituicao->id directamente — já vem na rota, não precisas navegar relações
        $verificacao = $this->notaService->podeSalvarOuFinalizar(
            $tdp->id,
            $periodo,
            $instituicao->id, // ← directo, sem navegar relações
            $isDirector
        );

        if (! $verificacao['pode']) {
            $mensagem = match ($verificacao['motivo']) {
                'pauta_finalizada' => 'Esta pauta já foi finalizada. Solicite autorização ao director para editar.',
                'prazo_encerrado' => 'O prazo de lançamento terminou. Solicite autorização ao director.',
                default => 'Não é possível salvar as notas.',
            };
            throw ValidationException::withMessages(['periodo' => $mensagem]);
        }

        $temInscricaoCancelada = TurmaAluno::query()
            ->whereIn('id', array_keys($validated['notas']))
            ->whereHas('aluno.inscricao', fn ($query) => $query->where('status', 'cancelado'))
            ->exists();

        if ($temInscricaoCancelada) {
            throw ValidationException::withMessages([
                'notas' => 'Não é possível lançar notas para alunos com matrícula cancelada.',
            ]);
        }

        $accao = $request->input('accao', 'guardar'); // 'guardar' ou 'finalizar'
        $turmaAlunoIds = array_keys($validated['notas']);
        $periodosAuditados = $periodo === 4 ? [4] : [1, 2, 3];
        $turmaAlunos = TurmaAluno::query()
            ->with(['aluno.user'])
            ->whereIn('id', $turmaAlunoIds)
            ->get()
            ->keyBy('id');
        $tdp->loadMissing(['turma', 'classeTurnoDisciplina.disciplina']);

        DB::transaction(function () use (
            $request,
            $auditLogger,
            $user,
            $tdp,
            $periodo,
            $periodosAuditados,
            $turmaAlunoIds,
            $turmaAlunos,
            $validated,
            $accao,
        ): void {
            $notasAntes = Nota::query()
                ->where('turma_disciplina_professor_id', $tdp->id)
                ->whereIn('turma_aluno_id', $turmaAlunoIds)
                ->whereIn('periodo', $periodosAuditados)
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (Nota $nota): string => $nota->turma_aluno_id.'|'.$nota->periodo);

            $this->notaService->lancarNotas($validated['notas'], $tdp->id, $periodo);

            TurmaAluno::with([
                'aluno',
                'notas',
                'turma.cursoClasseTurno.cursoClasse.classe',
                'turma.cursoClasseTurno.cursoClasse.cursoTutelado',
            ])->whereIn('id', $turmaAlunoIds)->each(function (TurmaAluno $ta): void {
                $this->pautaService->actualizarResultadoAluno($ta);
            });

            $statusAnterior = PautaStatus::query()
                ->where('turma_disciplina_professor_id', $tdp->id)
                ->where('periodo', $periodo)
                ->value('status');

            if ($accao === 'finalizar') {
                PautaStatus::updateOrCreate(
                    ['turma_disciplina_professor_id' => $tdp->id, 'periodo' => $periodo],
                    ['status' => 'finalizada', 'finalizada_em' => now(), 'finalizada_automaticamente' => false]
                );

                SolicitacaoEdicaoPauta::where('turma_disciplina_professor_id', $tdp->id)
                    ->where('periodo', $periodo)
                    ->where('status', 'aprovada')
                    ->whereNull('usada_em')
                    ->update(['usada_em' => now()]);
            }

            $notasDepois = Nota::query()
                ->where('turma_disciplina_professor_id', $tdp->id)
                ->whereIn('turma_aluno_id', $turmaAlunoIds)
                ->whereIn('periodo', $periodosAuditados)
                ->get()
                ->keyBy(fn (Nota $nota): string => $nota->turma_aluno_id.'|'.$nota->periodo);

            $camposAuditados = $periodo === 4
                ? ['media_trimestral' => 'Nota de recurso']
                : [
                    'mac' => 'MAC',
                    'nota_prova_professor' => 'NPP',
                    'nota_prova_trimestral' => 'NPT',
                    'faltas' => 'Faltas',
                    'media_trimestral' => 'Média trimestral',
                    'media_final' => 'Média final',
                    'situacao_trimestral' => 'Situação trimestral',
                    'situacao_anual' => 'Situação anual',
                ];

            foreach ($turmaAlunos as $turmaAlunoId => $turmaAluno) {
                $changes = [];

                foreach ($periodosAuditados as $periodoAuditado) {
                    $key = $turmaAlunoId.'|'.$periodoAuditado;
                    $notaAntes = $notasAntes->get($key);
                    $notaDepois = $notasDepois->get($key);
                    if ($notaDepois === null) {
                        continue;
                    }

                    foreach ($camposAuditados as $campo => $rotulo) {
                        $antes = $notaAntes?->getAttribute($campo);
                        $depois = $notaDepois->getAttribute($campo);
                        if ($antes !== $depois) {
                            $nomePeriodo = $periodoAuditado === 4
                                ? 'Recurso'
                                : "{$periodoAuditado}.º trimestre";
                            $changes["{$rotulo} — {$nomePeriodo}"] = [
                                'before' => $antes,
                                'after' => $depois,
                            ];
                        }
                    }
                }

                if ($changes === []) {
                    continue;
                }

                $nomeAluno = $turmaAluno->aluno?->user?->nome ?? "Aluno {$turmaAluno->aluno_id}";
                $disciplina = $tdp->classeTurnoDisciplina?->disciplina?->nome;
                $subjectLabel = collect([
                    $nomeAluno,
                    $tdp->turma?->nome,
                    $disciplina,
                ])->filter()->implode(' — ');

                $auditLogger->record(
                    $request,
                    $user,
                    AuditEvent::ACTION_GRADES_UPDATED,
                    $turmaAluno->aluno,
                    $subjectLabel,
                    $changes,
                );
            }

            if ($accao === 'finalizar') {
                $auditLogger->record(
                    $request,
                    $user,
                    AuditEvent::ACTION_GRADES_FINALIZED,
                    $tdp,
                    collect([
                        $tdp->turma?->nome,
                        $tdp->classeTurnoDisciplina?->disciplina?->nome,
                        $periodo === 4 ? 'Recurso' : "{$periodo}.º trimestre",
                    ])->filter()->implode(' — '),
                    [
                        'status' => [
                            'before' => match ($statusAnterior) {
                                'finalizada' => 'Finalizada',
                                'expirada' => 'Expirada',
                                default => 'Rascunho',
                            },
                            'after' => 'Finalizada',
                        ],
                    ],
                );
            }
        });

        return $accao === 'finalizar'
            ? back()->with('success', 'Pauta finalizada com sucesso.')
            : back()->with('success', 'Rascunho guardado.');

    }

    // NOVO endpoint
    // public function finalizar(Request $request, ...$routeParams)
    // {
    //     $validated = $request->validate([
    //         'tdp_id' => 'required|exists:turma_disciplina_professor,id',
    //         'periodo' => 'required|integer|in:1,2,3,4',
    //         'notas' => 'required|array',
    //         'notas.*.mac' => 'nullable|numeric|min:0|max:20',
    //         'notas.*.npp' => 'nullable|numeric|min:0|max:20',
    //         'notas.*.npt' => 'nullable|numeric|min:0|max:20',
    //         'notas.*.faltas' => 'nullable|integer|min:0',
    //         'notas.*.nota_recurso' => 'nullable|numeric|min:0|max:20',
    //     ]);

    //     $tdp = TurmaDisciplinaProfessor::findOrFail($validated['tdp_id']);
    //     $periodo = (int) $validated['periodo'];
    //     $isDirector = Auth::guard('tenant')->user()->hasAnyRole(['Director', 'Subdirector']);

    //     $verificacao = $this->notaService->podeSalvarOuFinalizar(
    //         $tdp->id,
    //         $periodo,
    //         $tdp = TurmaDisciplinaProfessor::with([
    //             'turma.cursoClasseTurno.cursoClasse.cursoTutelado'
    //         ])->findOrFail($validated['tdp_id']),
    //         $isDirector
    //     );

    //     if (!$verificacao['pode']) {
    //         throw ValidationException::withMessages(['periodo' => '...']);
    //     }

    //     // Salva as notas
    //     $this->notaService->lancarNotas($validated['notas'], $tdp->id, $periodo);

    //     // Finaliza
    //     PautaStatus::updateOrCreate(
    //         ['turma_disciplina_professor_id' => $tdp->id, 'periodo' => $periodo],
    //         [
    //             'status' => 'finalizada',
    //             'finalizada_em' => now(),
    //             'finalizada_automaticamente' => false,
    //         ]
    //     );

    //     // Marcar autorização como usada (se era edição autorizada)
    //     SolicitacaoEdicaoPauta::where('turma_disciplina_professor_id', $tdp->id)
    //         ->where('periodo', $periodo)
    //         ->where('status', 'aprovada')
    //         ->whereNull('usada_em')
    //         ->update(['usada_em' => now()]);

    //     // recalculo...

    //     return back()->with('success', 'Pauta finalizada com sucesso.');
    // }

    private function resolveTurmaDisciplinaProfessor(
        Turma $turma,
        ClasseTurnoDisciplina $classeTurnoDisciplina,
        ?string $anoLectivoId = null,
    ): ?TurmaDisciplinaProfessor {
        $yearCandidates = array_values(array_unique(array_filter([
            $anoLectivoId,
            $turma->ano_lectivo_id,
            $classeTurnoDisciplina->ano_lectivo_id,
        ], fn ($value) => filled($value))));

        $baseQuery = TurmaDisciplinaProfessor::with('classeTurnoDisciplina.disciplina')
            ->where('turma_id', $turma->id)
            ->where('classe_turno_disciplina_id', $classeTurnoDisciplina->id);

        $tdp = $baseQuery->first();

        if ($tdp) {
            return $tdp;
        }

        foreach ($yearCandidates as $candidateYearId) {
            $tdp = TurmaDisciplinaProfessor::with('classeTurnoDisciplina.disciplina')
                ->where('turma_id', $turma->id)
                ->where('classe_turno_disciplina_id', $classeTurnoDisciplina->id)
                ->whereHas('classeTurnoDisciplina', function ($query) use ($candidateYearId): void {
                    $query->where('ano_lectivo_id', $candidateYearId);
                })
                ->first();

            if ($tdp) {
                return $tdp;
            }
        }

        return TurmaDisciplinaProfessor::with('classeTurnoDisciplina.disciplina')
            ->where('turma_id', $turma->id)
            ->whereHas('classeTurnoDisciplina', function ($query) use ($classeTurnoDisciplina): void {
                $query->where('curso_classe_turno_id', $classeTurnoDisciplina->curso_classe_turno_id)
                    ->where('disciplina_id', $classeTurnoDisciplina->disciplina_id);
            })
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * Função para formatar as notas de uma aluno de uma disciplina
     */
    private function formatarNota(Nota $n): array
    {
        return [
            'id' => $n->id,
            'periodo' => $n->periodo,
            'mac' => $n->mac,
            'nota_prova_professor' => $n->nota_prova_professor,
            'nota_prova_trimestral' => $n->nota_prova_trimestral,
            'media_trimestral' => ArredondamentoHelper::roundToHalf($n->media_trimestral),
            'media_final' => ArredondamentoHelper::roundToHalf($n->media_final),
            'faltas' => $n->faltas,
            'situacao_trimestral' => $n->situacao_trimestral,
            'situacao_anual' => $n->situacao_anual,
        ];
    }
}
