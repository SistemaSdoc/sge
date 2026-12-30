<?php

namespace App\Actions\Tenant\Aluno;

use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\HistoricoNota;
use App\Models\Tenant\HistoricoResultado;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Services\Tenant\AnoLectivo\AnoLectivoResolverService;
use App\Services\Tenant\PreencherHistoricoService;
use App\Services\Tenant\NotaAlunoService;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Prepara o perfil, o histórico e as opções académicas do aluno. */
class PrepareAlunoShow
{
    public function __construct(
        private readonly AnoLectivoResolverService $anoLectivoResolverService,
        private readonly PreencherHistoricoService $preencherHistoricoService,
        private readonly NotaAlunoService $notaAlunoService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Aluno $aluno, Request $request, User $user): array
    {
        $anoLectivoId = filled($request->query('ano_lectivo_id'))
            ? $request->query('ano_lectivo_id')
            : $this->anoLectivoResolverService->obterAnoLectivoDefault();

        $aluno->load([
            'inscricao.candidato:id,nome,bi,email,telefone,genero,nacionalidade,naturalidade,morada,filiacao,data_nascimento',
            'inscricao.cursoClasseTurno.turno:id,nome',
            'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso:id,nome',
            'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao:id,nome',
            'turmas' => fn ($query) => $query->wherePivot('activo', true)
                ->where('turmas.ano_lectivo_id', $anoLectivoId)
                ->with([
                    'cursoClasseTurno.cursoClasse.classe:id,nome',
                    'anoLectivo:id,nome',
                ]),
        ])->where('inscricao.status', '!=', 'cancelado');

        $turmaNoAno = $aluno->turmas()
            ->wherePivot('activo', true)
            ->where('turmas.ano_lectivo_id', $anoLectivoId)
            ->with(['cursoClasseTurno.cursoClasse.classe', 'anoLectivo'])
            ->first();

        if (! $turmaNoAno) {
            $turmaNoAno = $aluno->turmas()
                ->wherePivot('activo', true)
                ->wherePivot('is_historico', false)
                ->with(['cursoClasseTurno.cursoClasse.classe', 'anoLectivo'])
                ->latest('turmas.created_at')
                ->first();
        }

        $canManageHistorico = $user->can('manageHistorico', $aluno);
        $pendentes = $canManageHistorico
            ? $this->preencherHistoricoService->obterClassesFaltando($aluno)
            : [];

        $alunoComInscricao = Aluno::find($aluno->id);
        $inscricao = $alunoComInscricao->inscricao?->loadMissing([
            'cursoClasseTurno.cursoClasse.classe',
        ]);

        $cursoClasseActual = $inscricao?->cursoClasseTurno?->cursoClasse;
        $cursoTuteladoId = $cursoClasseActual?->curso_tutelado_id;

        if ($canManageHistorico && $cursoTuteladoId) {
            $pendingClassIds = collect($pendentes)->pluck('curso_classe_id');
            $historicoClassIds = CursoClasse::query()
                ->where('curso_tutelado_id', $cursoTuteladoId)
                ->whereIn('id', $pendingClassIds)
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all();

            $pendentes = collect($pendentes)
                ->filter(fn (array $pending): bool => in_array((string) $pending['curso_classe_id'], $historicoClassIds, true))
                ->values()
                ->all();
        }

        $dadosNotas = $this->notaAlunoService->dadosAluno(
            $aluno,
            $request->query('classe_id'),
        );

        $historico = $this->historicoAcademico($aluno);

        $anosLectivos = AnoLectivo::where('activo', false)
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
                ? CursoClasseTurno::query()
                    ->where('curso_classe_id', $request->query('curso_classe_id'))
                    ->when(
                        $canManageHistorico,
                        fn ($query) => $query->whereHas(
                            'cursoClasse',
                            fn ($query) => $query->where('curso_tutelado_id', $cursoTuteladoId),
                        ),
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
                    ->when(
                        $canManageHistorico,
                        fn ($query) => $query->whereHas(
                            'cursoClasseTurno.cursoClasse',
                            fn ($query) => $query->where('curso_tutelado_id', $cursoTuteladoId),
                        ),
                    )
                    ->get()
                    ->map(fn ($turma) => [
                        'id' => $turma->id,
                        'nome' => $turma->nome,
                    ])
                : []
        );

        return [
            'aluno' => [
                'id' => $aluno->id,
                'matricula' => $aluno->matricula,
                'inscricao_id' => $aluno->inscricao_id,
                'numero_processo' => $aluno->numero_processo,
                'nome' => $aluno->inscricao?->candidato?->nome,
                'bi' => $aluno->inscricao?->candidato?->bi,
                'email' => $aluno->inscricao?->candidato?->email,
                'telefone' => $aluno->inscricao?->candidato?->telefone,
                'nacionalidade' => $aluno->inscricao?->candidato?->nacionalidade,
                'naturalidade' => $aluno->inscricao?->candidato?->naturalidade,
                'morada' => $aluno->inscricao?->candidato?->morada,
                'filiacao' => $aluno->inscricao?->candidato?->filiacao,
                'data_nascimento' => $aluno->inscricao?->candidato?->data_nascimento,
                'curso' => $aluno->inscricao?->cursoClasseTurno?->cursoClasse?->cursoTutelado?->instituicaoCurso?->curso?->nome,
                'instituicao' => $aluno->inscricao?->cursoClasseTurno?->cursoClasse?->cursoTutelado?->instituicaoCurso?->instituicao?->nome,
                'turno' => $aluno->inscricao?->cursoClasseTurno?->turno?->nome,
                'turma' => [
                    'id' => $turmaNoAno?->id,
                    'nome' => $turmaNoAno?->nome,
                    'classe' => $turmaNoAno?->cursoClasseTurno?->cursoClasse?->classe?->nome,
                    'ano_lectivo' => $turmaNoAno?->anoLectivo?->nome,
                ],
                'notas' => $dadosNotas['notas'],
                'resultado_final' => $dadosNotas['resultado_final'],
                'historico' => $historico,
                'can' => [
                    'view' => $user->can('view', $aluno),
                    'update' => $user->can('update', $aluno),
                    'delete' => $user->can('delete', $aluno),
                    'cancelar_matricula' => $aluno->inscricao !== null
                        && $user->can('cancelar', $aluno->inscricao),
                    'manageHistorico' => $canManageHistorico,
                ],
                'remocao' => $user->isSuperAdmin() ? $aluno->podeSerRemovido() : null,
            ],
            'historicoPendente' => $pendentes,
            'classesFaltando' => $pendentes,
            'anosLectivos' => $anosLectivos,
            'turnos' => $turnos,
            'turmasPorTurno' => $turmasPorTurno,
        ];
    }


/**
 * Histórico importado, agrupado por inscrição/classe do próprio aluno.
 *
 * @return array<int, array<string, mixed>>
 */
private function historicoAcademico(Aluno $aluno): array
{
    $notasHistoricas = HistoricoNota::query()
        ->where('aluno_id', $aluno->id)
        ->with('disciplina')
        ->get([
            'id',
            'turma_aluno_id',
            'disciplina_id',
            'mt1',
            'mt2',
            'mt3',
            'mfd',
        ]);

    $resultadosHistoricos = HistoricoResultado::query()
        ->where('aluno_id', $aluno->id)
        ->get([
            'id',
            'turma_aluno_id',
            'resultado_final',
            'quadro_honra',
        ]);

    $inscricaoIds = $notasHistoricas->pluck('turma_aluno_id')
        ->merge($resultadosHistoricos->pluck('turma_aluno_id'))
        ->filter()
        ->unique()
        ->values();

    if ($inscricaoIds->isEmpty()) {
        return [];
    }

    $notasPorInscricao = $notasHistoricas->groupBy('turma_aluno_id');

    $inscricoes = TurmaAluno::query()
        ->where('aluno_id', $aluno->id)
        ->whereIn('id', $inscricaoIds)
        ->with([
            'turma.cursoClasseTurno.cursoClasse.classe',
            'turma.anoLectivo',
        ])
        ->get()
        ->keyBy('id');

    return $inscricaoIds
        ->map(function ($inscricaoId) use (
            $inscricoes,
            $notasPorInscricao,
            $resultadosHistoricos
        ) {
            $inscricao = $inscricoes->get($inscricaoId);

            if (! $inscricao || ! $inscricao->turma) {
                return null;
            }

            $turma = $inscricao->turma;

            $resultado = $resultadosHistoricos->firstWhere(
                'turma_aluno_id',
                $inscricaoId,
            );

            $nomeClasse = $turma->cursoClasseTurno
                ?->cursoClasse
                ?->classe
                ?->nome;

            $classificacoes = $notasPorInscricao
                ->get($inscricaoId, collect())
                ->map(fn (HistoricoNota $nota) => [
                    'id' => (string) $nota->id,
                    'disciplina' => $nota->disciplina?->nome
                        ?? 'Disciplina não identificada',
                    'mt1' => $nota->mt1,
                    'mt2' => $nota->mt2,
                    'mt3' => $nota->mt3,
                    'mfd' => $nota->mfd,
                ])
                ->sortBy('disciplina')
                ->values()
                ->all();

            return [
                'id' => (string) $inscricaoId,
                'classe' => $nomeClasse ?? 'Classe não identificada',
                'ano_lectivo' => $turma->anoLectivo?->nome
                    ?? 'Ano lectivo não identificado',
                'resultado' => $resultado?->resultado_final
                    ?? $inscricao->resultado,
                'status' => $resultado?->resultado_final
                    ?? $inscricao->situacao,
                'disciplinas_count' => count($classificacoes),
                'quadro_honra' => $resultado?->quadro_honra,
                'classificacoes' => $classificacoes,
            ];
        })
        ->filter()
        ->sortByDesc('ano_lectivo')
        ->values()
        ->all();
}


}
