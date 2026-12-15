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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class NotaDisciplinaRecursoController extends Controller
{
    public function __construct(
        private readonly NotaService $notaService,
        private readonly PautaService $pautaService,
    ) {}

    /**
     * Lista as notas das provas do recurso dos alunos de uma turma ...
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
        $tdp = TurmaDisciplinaProfessor::with('classeTurnoDisciplina.disciplina')
            ->where('turma_id', $turma->id)
            ->where('classe_turno_disciplina_id', $classeTurnoDisciplina->id)
            ->firstOrFail();

        Gate::authorize('view', $tdp);
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $turmaAlunos = TurmaAluno::with([
            'aluno.inscricao.candidato:id,nome',
            'notas' => fn ($q) => $q->where('turma_disciplina_professor_id', $tdp->id)
                ->whereIn('periodo', [3, 4]),
        ])
            ->where('turma_id', $turma->id)
            ->whereHas('aluno', fn ($query) => $query->inscricaoNaoCancelada())
            ->where('situacao', 'activo')
            ->where('activo', true)
            ->where(function ($query) use ($tdp): void {
                $query
                    ->whereHas('notas', fn ($q) => $q
                        ->where('turma_disciplina_professor_id', $tdp->id)
                        ->where('periodo', 3)
                        ->whereNotNull('media_final')
                        ->where('media_final', '>=', 7)
                        ->where('media_final', '<', 10))
                    ->orWhereHas('notas', fn ($q) => $q
                        ->where('turma_disciplina_professor_id', $tdp->id)
                        ->where('periodo', 4));
            })
            ->orderBy('id')
            ->paginate(20, ['*'], 'page_alunos');

        $alunos = $turmaAlunos->getCollection()->map(fn ($ta) => [
            'turma_aluno_id' => $ta->id,
            'aluno_id' => $ta->aluno->id,
            'nome' => $ta->aluno->inscricao?->candidato?->nome,
            'tdp_id' => $tdp->id,
            'media_final_p3' => ArredondamentoHelper::roundToHalf(
                $ta->notas->firstWhere('periodo', 3)?->media_final,
            ),
            'nota_recurso' => $ta->notas->firstWhere('periodo', 4)?->media_trimestral,
        ])->all();

        // ✅ Renderizar a página correcta do recurso
        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/turmas/disciplinas/notas-recurso/create',
            [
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
                'can' => [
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
                ],
                'classeTurnoDisciplina' => [
                    'id' => $classeTurnoDisciplina->id,
                    'nome' => $tdp->classeTurnoDisciplina->disciplina->nome,
                ],
                'alunos' => [
                    'data' => $alunos,
                    'current_page' => $turmaAlunos->currentPage(),
                    'last_page' => $turmaAlunos->lastPage(),
                ],
                'pode_lancar_recurso' => true, // lógica de permissão aqui se necessário
                'disciplina' => [
                    'id' => $classeTurnoDisciplina->id,
                    'sigla' => $tdp->classeTurnoDisciplina->disciplina->sigla,
                    'nome' => $tdp->classeTurnoDisciplina->disciplina->nome,
                ],
            ]
        );
    }

    /**
     * Mostra o formulário de lançamento das notas das provas do recurso dos alunos de uma turma ...
     */
    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        Turma $turma,
    ) {
        $pauta = $this->pautaService->gerarPauta($turma, 4, 5);

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/turmas/notas/recurso/create', [
            'instituicaoId' => $instituicao->id,
            'cursoId' => $cursoTutelado->id,
            'turmaId' => $turma->id,
            'turma' => $pauta['turma'],
            'disciplinas' => $pauta['disciplinas'],
            'resumo' => $pauta['resumo'],
            'alunos' => $pauta['alunos'],
        ]);
    }

    /**
     * Salva as notas das provas do recurso dos alunos de uma turma ...
     */
    public function store(
        Request $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        ClasseTurnoDisciplina $classeTurnoDisciplina,
        TenantAuditLogger $auditLogger,
    ): RedirectResponse {
        $tdp = TurmaDisciplinaProfessor::query()
            ->where('turma_id', $turma->id)
            ->where('classe_turno_disciplina_id', $classeTurnoDisciplina->id)
            ->firstOrFail();

        Gate::authorize('view', $tdp);
        Gate::authorize('create', [Nota::class, $tdp]);

        $validated = $request->validate([
            'lancamentos' => 'required|array|min:1',
            'lancamentos.*.turma_aluno_id' => [
                'required',
                Rule::exists('turma_aluno', 'id')->where('turma_id', $turma->id),
            ],
            'lancamentos.*.tdp_id' => ['required', Rule::in([$tdp->id])],
            'lancamentos.*.nota_recurso' => 'nullable|numeric|min:0|max:20',
        ]);

        $idsTurmaAluno = collect($validated['lancamentos'])
            ->pluck('turma_aluno_id')
            ->unique();
        $temInscricaoCancelada = TurmaAluno::query()
            ->where('turma_id', $turma->id)
            ->whereIn('id', $idsTurmaAluno)
            ->whereHas('aluno.inscricao', fn ($query) => $query->where('status', 'cancelado'))
            ->exists();

        if ($temInscricaoCancelada) {
            throw ValidationException::withMessages([
                'lancamentos' => 'Não é possível lançar notas para alunos com matrícula cancelada.',
            ]);
        }

        if (! $this->notaService->periodoPodeSerLancado($tdp->id, 4)) {
            throw ValidationException::withMessages([
                'lancamentos' => 'Primeiro lança os três trimestres anteriores para continuar.',
            ]);
        }

        $notasPorAluno = collect($validated['lancamentos'])
            ->keyBy('turma_aluno_id')
            ->map(fn ($lancamento) => [
                'nota_recurso' => $lancamento['nota_recurso'],
            ])
            ->all();

        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $alunoIds = array_keys($notasPorAluno);
        $turmaAlunos = TurmaAluno::query()
            ->with(['aluno.user'])
            ->whereIn('id', $alunoIds)
            ->get()
            ->keyBy('id');
        $tdp->loadMissing(['turma', 'classeTurnoDisciplina.disciplina']);

        DB::transaction(function () use ($request, $auditLogger, $user, $tdp, $alunoIds, $turmaAlunos, $notasPorAluno): void {
            $notasAntes = Nota::query()
                ->where('turma_disciplina_professor_id', $tdp->id)
                ->where('periodo', 4)
                ->whereIn('turma_aluno_id', $alunoIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('turma_aluno_id');

            $this->notaService->lancarNotas($notasPorAluno, $tdp->id, 4);

            $notasDepois = Nota::query()
                ->where('turma_disciplina_professor_id', $tdp->id)
                ->where('periodo', 4)
                ->whereIn('turma_aluno_id', $alunoIds)
                ->get()
                ->keyBy('turma_aluno_id');

            foreach ($turmaAlunos as $turmaAlunoId => $turmaAluno) {
                $antes = $notasAntes->get($turmaAlunoId)?->media_trimestral;
                $depois = $notasDepois->get($turmaAlunoId)?->media_trimestral;
                if ($antes === $depois) {
                    continue;
                }

                $nomeAluno = $turmaAluno->aluno?->user?->nome ?? "Aluno {$turmaAluno->aluno_id}";
                $subjectLabel = collect([
                    $nomeAluno,
                    $tdp->turma?->nome,
                    $tdp->classeTurnoDisciplina?->disciplina?->nome,
                ])->filter()->implode(' — ');

                $auditLogger->record(
                    $request,
                    $user,
                    AuditEvent::ACTION_GRADES_UPDATED,
                    $turmaAluno->aluno,
                    $subjectLabel,
                    ['Nota de recurso' => ['before' => $antes, 'after' => $depois]],
                );
            }
        });

        return back();
    }

    /**
     * Função para formatar as notas de uma aluno
     */
    private function formatarNota(Nota $nota): array
    {
        return [
            'id' => $nota->id,
            'periodo' => $nota->periodo,
            'mac' => $nota->mac,
            'nota_prova_professor' => $nota->nota_prova_professor,
            'nota_prova_trimestral' => $nota->nota_prova_trimestral,
            'media_trimestral' => $nota->media_trimestral,
            'media_final' => $nota->media_final,
            'faltas' => $nota->faltas,
            'situacao_trimestral' => $nota->situacao_trimestral,
            'situacao_anual' => $nota->situacao_anual,
        ];
    }
}
