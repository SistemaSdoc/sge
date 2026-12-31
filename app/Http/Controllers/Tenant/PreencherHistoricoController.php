<?php

namespace App\Http\Controllers\Tenant;

use App\Helpers\ArredondamentoHelper;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\Nota;
use App\Models\Tenant\PautaStatus;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;
use App\Services\Tenant\NotaService;
use App\Services\Tenant\Pauta\PautaService;
use App\Services\Tenant\PreencherHistoricoService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class PreencherHistoricoController extends Controller
{
    public function __construct(
        private readonly PreencherHistoricoService $service,
        private readonly NotaService $notaService,
        private readonly PautaService $pautaService,
    ) {}

    /**
     * Mostra o formulário de lançamento do histórico académico de um aluno.
     *
     * A turma histórica já foi criada pelo método confirmar().
     * Aqui listamos todas as disciplinas dessa turma e as notas já lançadas.
     */
    public function iniciar(Request $request, Aluno $aluno)
    {
        Gate::authorize('manageHistorico', $aluno);

        $aluno->loadMissing([
            'inscricao.candidato:id,nome',
            'inscricao.cursoClasseTurno.cursoClasse',
        ]);

        $cursoTuteladoId = $aluno->inscricao?->cursoClasseTurno
            ?->cursoClasse?->curso_tutelado_id;

        abort_unless($cursoTuteladoId, 403, 'Não foi possível identificar o curso do aluno.');

        $classesFaltando = collect($this->service->obterClassesFaltando($aluno))
            ->filter(fn (array $classe) => ! $classe['em_curso'])
            ->filter(fn (array $classe) => \App\Models\Tenant\CursoClasse::query()
                ->whereKey($classe['curso_classe_id'])
                ->where('curso_tutelado_id', $cursoTuteladoId)
                ->exists())
            ->values()
            ->all();

        abort_if(empty($classesFaltando), 404, 'Não existem classes históricas pendentes para este aluno.');

        $anosLectivos = \App\Models\Central\AnoLectivo::query()
            ->where('activo', false)
            ->orderBy('data_fim', 'desc')
            ->limit(5)
            ->get()
            ->map(fn ($anoLectivo) => [
                'id' => $anoLectivo->id,
                'nome' => $anoLectivo->nome,
            ])
            ->toArray();

        $turnos = Inertia::optional(
            fn () => $request->filled('ano_lectivo_id') && $request->filled('curso_classe_id')
                ? \App\Models\Tenant\CursoClasseTurno::query()
                    ->where('curso_classe_id', $request->query('curso_classe_id'))
                    ->whereHas(
                        'cursoClasse',
                        fn ($query) => $query->where('curso_tutelado_id', $cursoTuteladoId),
                    )
                    ->with('turno:id,nome')
                    ->get()
                    ->map(fn ($cursoClasseTurno) => [
                        'id' => $cursoClasseTurno->id,
                        'turno_nome' => $cursoClasseTurno->turno?->nome,
                    ])
                : []
        );

        $turmasPorTurno = Inertia::optional(
            fn () => $request->filled('ano_lectivo_id') && $request->filled('curso_classe_turno_id')
                ? Turma::query()
                    ->where('ano_lectivo_id', $request->query('ano_lectivo_id'))
                    ->where('curso_classe_turno_id', $request->query('curso_classe_turno_id'))
                    ->whereHas(
                        'cursoClasseTurno.cursoClasse',
                        fn ($query) => $query->where('curso_tutelado_id', $cursoTuteladoId),
                    )
                    ->get()
                    ->map(fn ($turma) => [
                        'id' => $turma->id,
                        'nome' => $turma->nome,
                    ])
                : []
        );

        return Inertia::render('tenant/preencher-historico/iniciar', [
            'aluno' => [
                'id' => $aluno->id,
                'matricula' => $aluno->matricula,
                'nome' => $aluno->inscricao?->candidato?->nome,
            ],
            'classesFaltando' => $classesFaltando,
            'anosLectivos' => $anosLectivos,
            'turnos' => $turnos,
            'turmasPorTurno' => $turmasPorTurno,
        ]);
    }

    public function create(Request $request, Aluno $aluno)
    {
        Gate::authorize('manageHistorico', $aluno);

        $turmaAluno = TurmaAluno::with([
            'turma.cursoClasseTurno.cursoClasse.classe',
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado',
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
        ])
            ->where('aluno_id', $aluno->id)
            ->findOrFail($request->query('turma_aluno_id'));

        $turma = $turmaAluno->turma;
        $this->assertHistoricoTurmaIsInStudentCourse($aluno, $turmaAluno);

        abort_unless((bool) $turmaAluno->is_historico, 404);

        $cursoClasseTurno = $turma->cursoClasseTurno;

        // Todos os TDPs desta turma (uma linha por disciplina)
        $tdps = TurmaDisciplinaProfessor::with('classeTurnoDisciplina.disciplina')
            ->where('turma_id', $turma->id)
            ->get();

        // Notas já lançadas para este turmaAluno, indexadas por tdp_id
        $notasExistentes = Nota::where('turma_aluno_id', $turmaAluno->id)
            ->get()
            ->groupBy('turma_disciplina_professor_id');

        $disciplinas = $tdps->map(function (TurmaDisciplinaProfessor $tdp) use ($notasExistentes) {
            $notas = $notasExistentes->get($tdp->id, collect());

            return [
                'tdp_id' => $tdp->id,
                'id' => $tdp->classeTurnoDisciplina->id,
                'nome' => $tdp->classeTurnoDisciplina->disciplina?->nome,
                'sigla' => $tdp->classeTurnoDisciplina->disciplina?->sigla,
                'notas' => $notas->keyBy('periodo')->map(fn ($n) => $this->formatarNota($n)),
            ];
        });

        $instituicao = $turma->cursoClasseTurno
            ->cursoClasse
            ->cursoTutelado
            ->instituicao;

        return Inertia::render('tenant/preencher-historico/create', [
            'aluno' => [
                'id' => $aluno->id,
                'nome' => $aluno->inscricao?->candidato?->nome,
                'matricula' => $aluno->matricula,
            ],
            'turmaAluno' => [
                'id' => $turmaAluno->id,
            ],
            'turma' => [
                'id' => $turma->id,
                'nome' => $turma->nome,
                'ano_lectivo' => $turma->anoLectivo?->nome,
                'classe' => $cursoClasseTurno->cursoClasse->classe->nome ?? null,
                'turno' => $cursoClasseTurno->turno?->nome ?? null,
            ],
            'disciplinas' => $disciplinas->values(),
            'can' => [
                'lancar' => Auth::guard('tenant')->user()->can('manageHistorico', $aluno),
            ],
        ]);
    }

    /**
     * Salva as notas do histórico académico.
     *
     * Recebe: turma_aluno_id, periodo, notas[tdp_id][mac|npp|npt|faltas]
     * Segue o mesmo padrão do NotaDisciplinaController@store.
     */
    public function store(Request $request, Aluno $aluno, TenantAuditLogger $auditLogger)
    {
        Gate::authorize('manageHistorico', $aluno);

        $validated = $request->validate([
            'turma_aluno_id' => 'required|uuid|exists:turma_aluno,id',
            'periodo' => 'required|integer|in:1,2,3',
            'notas' => 'required|array',
            'notas.*.mac' => 'nullable|numeric|min:0|max:20',
            'notas.*.npp' => 'nullable|numeric|min:0|max:20',
            'notas.*.npt' => 'nullable|numeric|min:0|max:20',
            'notas.*.faltas' => 'nullable|integer|min:0',
            'accao' => 'required|in:guardar,finalizar',
        ]);

        $turmaAluno = TurmaAluno::with([
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado',
            'aluno',
            'turma.cursoClasseTurno.cursoClasse',
        ])->findOrFail($validated['turma_aluno_id']);

        abort_unless((string) $turmaAluno->aluno_id === (string) $aluno->getKey(), 404);
        abort_unless((bool) $turmaAluno->is_historico, 404);
        $this->assertHistoricoTurmaIsInStudentCourse($aluno, $turmaAluno);

        $tdpIds = array_keys($validated['notas']);
        $tdpsDaTurma = TurmaDisciplinaProfessor::query()
            ->where('turma_id', $turmaAluno->turma_id)
            ->whereIn('id', $tdpIds)
            ->count();

        abort_unless($tdpsDaTurma === count($tdpIds), 404);

        $periodo = (int) $validated['periodo'];
        $action = $validated['accao'] === 'finalizar'
            ? AuditEvent::ACTION_HISTORY_GRADES_FINALIZED
            : AuditEvent::ACTION_HISTORY_GRADES_SAVED;
        /** @var User $actor */
        $actor = $request->user();

        if ($validated['accao'] === 'finalizar') {
            $temNotas = false;
            foreach ($validated['notas'] as $valores) {
                if ($valores['mac'] !== null || $valores['npp'] !== null || $valores['npt'] !== null || $valores['faltas'] !== null) {
                    $temNotas = true;
                    break;
                }
            }

            if (! $temNotas) {
                return back()->withErrors(['error' => 'Deve preencher pelo menos uma nota antes de finalizar o trimestre.']);
            }
        }

        DB::transaction(function () use (
            $request,
            $actor,
            $turmaAluno,
            $validated,
            $periodo,
            $action,
            $auditLogger,
        ): void {
            $notasAntes = Nota::query()
                ->where('turma_aluno_id', $turmaAluno->id)
                ->where('periodo', $periodo)
                ->whereIn('turma_disciplina_professor_id', array_keys($validated['notas']))
                ->get()
                ->keyBy('turma_disciplina_professor_id');

            foreach ($validated['notas'] as $tdpId => $valores) {
                $this->notaService->lancarNotas(
                    [$turmaAluno->id => $valores],
                    $tdpId,
                    $periodo
                );
            }

            Nota::where('turma_aluno_id', $turmaAluno->id)
                ->where('periodo', $periodo)
                ->update(['is_rascunho' => $validated['accao'] === 'guardar']);

            if ($validated['accao'] === 'finalizar' && ! $turmaAluno->is_historico) {
                $tdpIds = TurmaDisciplinaProfessor::where('turma_id', $turmaAluno->turma_id)
                    ->pluck('id');

                foreach ($tdpIds as $tdpId) {
                    PautaStatus::updateOrCreate(
                        ['turma_disciplina_professor_id' => $tdpId, 'periodo' => $periodo],
                        ['status' => 'finalizada', 'finalizada_em' => now(), 'finalizada_automaticamente' => false]
                    );
                }
            }

            $notasDepois = Nota::query()
                ->with('turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina')
                ->where('turma_aluno_id', $turmaAluno->id)
                ->where('periodo', $periodo)
                ->whereIn('turma_disciplina_professor_id', array_keys($validated['notas']))
                ->get()
                ->keyBy('turma_disciplina_professor_id');
            $camposNota = [
                'mac' => ['atributo' => 'mac', 'rotulo' => 'MAC'],
                'npp' => ['atributo' => 'nota_prova_professor', 'rotulo' => 'NPP'],
                'npt' => ['atributo' => 'nota_prova_trimestral', 'rotulo' => 'NPT'],
                'faltas' => ['atributo' => 'faltas', 'rotulo' => 'Faltas'],
                'rascunho' => ['atributo' => 'is_rascunho', 'rotulo' => 'Rascunho'],
            ];
            $notasAlteradas = [];
            foreach ($validated['notas'] as $tdpId => $valores) {
                foreach ($camposNota as $campoPedido => $campo) {
                    $antes = $notasAntes->get($tdpId)?->{$campo['atributo']};
                    $depois = $notasDepois->get($tdpId)?->{$campo['atributo']};
                    if ($antes !== $depois) {
                        $disciplina = $notasDepois->get($tdpId)
                            ?->turmaDisciplinaProfessor
                            ?->classeTurnoDisciplina
                            ?->disciplina
                            ?->nome ?? 'Disciplina';
                        $notasAlteradas["{$disciplina} — {$campo['rotulo']}"] = [
                            'before' => $antes,
                            'after' => $depois,
                        ];
                    }
                }
            }

            $auditLogger->record(
                $request,
                $actor,
                $action,
                $turmaAluno,
                "Histórico académico — associação {$turmaAluno->id}",
                [
                    'periodo' => ['before' => null, 'after' => $periodo],
                    'accao' => ['before' => null, 'after' => $validated['accao']],
                    ...$notasAlteradas,
                ],
            );
        });

        if ($validated['accao'] === 'finalizar') {
            return back()->with('success', 'Histórico do trimestre '.$periodo.' finalizado com sucesso.');
        }

        return back()->with('success', 'Rascunho do trimestre '.$periodo.' guardado.');
    }

    /**
     * POST /historico/:aluno/confirmar
     * Cria o TurmaAluno histórico e redireciona para o create.
     */
    public function confirmar(Request $request, Aluno $aluno, TenantAuditLogger $auditLogger)
    {
        Gate::authorize('manageHistorico', $aluno);

        $validated = $request->validate([
            'turma_id' => 'required|uuid|exists:turmas,id',
        ]);

        $turma = Turma::query()
            ->with('cursoClasseTurno.cursoClasse.cursoTutelado')
            ->findOrFail($validated['turma_id']);
        $cursoClasseActual = $aluno->inscricao?->cursoClasseTurno?->cursoClasse;
        $cursoClasseActualId = $cursoClasseActual?->getKey();
        $cursoTuteladoActualId = $cursoClasseActual?->curso_tutelado_id;
        $classesFaltando = collect($this->service->obterClassesFaltando($aluno))
            ->pluck('curso_classe_id')
            ->map(fn ($id): string => (string) $id);

        abort_unless(
            (string) $turma->cursoClasseTurno?->curso_classe_id !== (string) $cursoClasseActualId
                && (string) $turma->cursoClasseTurno?->cursoClasse?->curso_tutelado_id === (string) $cursoTuteladoActualId
                && $classesFaltando->contains((string) $turma->cursoClasseTurno?->curso_classe_id),
            404,
        );

        try {
            $instituicaoId = Auth::guard('tenant')->user()?->instituicao_id;
            /** @var User $actor */
            $actor = $request->user();
            $turmaAluno = DB::transaction(function () use (
                $request,
                $actor,
                $aluno,
                $validated,
                $instituicaoId,
                $auditLogger,
            ): TurmaAluno {
                $turmaAluno = $this->service->criarTurmaAlunoHistorico(
                    $aluno,
                    $validated['turma_id'],
                    $instituicaoId
                );
                $auditLogger->record(
                    $request,
                    $actor,
                    AuditEvent::ACTION_HISTORY_CLASS_CREATED,
                    $turmaAluno,
                    "Histórico académico — associação {$turmaAluno->id}",
                    [
                        'turma_id' => ['before' => null, 'after' => $turmaAluno->turma_id],
                        'is_historico' => ['before' => null, 'after' => (bool) $turmaAluno->is_historico],
                    ],
                );

                return $turmaAluno;
            });

            // Inertia precisa de um redirect para navegar —
            // o modal fecha via onSuccess antes da navegação acontecer
            return redirect()
                ->to(
                    route('tenant.dashboard.preencher-historico.create', ['aluno' => $aluno->id])
                    .'?turma_aluno_id='.$turmaAluno->id
                )
                ->with('success', 'Histórico criado. Procede ao lançamento de notas.');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    private function assertHistoricoTurmaIsInStudentCourse(Aluno $aluno, TurmaAluno $turmaAluno): void
    {
        $cursoActualId = $aluno->inscricao?->cursoClasseTurno?->cursoClasse?->curso_tutelado_id;
        $cursoHistoricoId = $turmaAluno->turma?->cursoClasseTurno?->cursoClasse?->curso_tutelado_id;

        abort_unless(
            $cursoActualId !== null
                && (string) $cursoHistoricoId === (string) $cursoActualId
                && (string) $turmaAluno->aluno_id === (string) $aluno->getKey(),
            404,
        );
    }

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
