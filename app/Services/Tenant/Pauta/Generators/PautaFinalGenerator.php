<?php

namespace App\Services\Tenant\Pauta\Generators;

use App\Models\Tenant\Nota;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Services\Tenant\Pauta\Concerns\CarregaDisciplinas;
use App\Services\Tenant\Pauta\Concerns\ResolveSituacaoNota;
use App\Services\Tenant\Pauta\Concerns\VerificaClasseSeguinte;
use App\Services\Tenant\ConselhoNotaResolverService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PautaFinalGenerator
{
    use CarregaDisciplinas, ResolveSituacaoNota, VerificaClasseSeguinte;

    public function __construct(
        private readonly ConselhoNotaResolverService $conselhoNotaResolver,
    ) {}

    public function gerar(Turma $turma, int $perPage = 20, ?string $filtro = null): array
    {
        $disciplinas = $this->carregarDisciplinas($turma);

        $query = TurmaAluno::with([
            'aluno.inscricao.candidato:id,nome',
            'turma.cursoClasseTurno.cursoClasse.classe',
            'notas' => fn ($q) => $q->whereIn('periodo', [1, 2, 3]),
        ])
            ->select('turma_aluno.*')
            ->join('alunos', 'alunos.id', '=', 'turma_aluno.aluno_id')
            ->join('inscricoes', 'inscricoes.id', '=', 'alunos.inscricao_id')
            ->join('candidatos', 'candidatos.id', '=', 'inscricoes.candidato_id')
            ->where('turma_aluno.turma_id', $turma->id)
            ->whereHas('aluno', fn ($query) => $query->inscricaoNaoCancelada())
            ->where('turma_aluno.activo', true)
            ->orderBy('candidatos.nome')
            ->orderBy('turma_aluno.id');

        $alunosCalculados = $query->get()
            ->values()
            ->map(fn ($ta, int $index) => $this->montarAluno(
                $this->conselhoNotaResolver->resolver($ta),
                $index + 1,
                $disciplinas,
            ));
        $alunosFiltrados = $filtro
            ? $alunosCalculados->where('resultado', $filtro)->values()
            : $alunosCalculados;
        $pagina = LengthAwarePaginator::resolveCurrentPage('page_pautas');
        $alunos = new LengthAwarePaginator(
            $alunosFiltrados->forPage($pagina, $perPage)->values(),
            $alunosFiltrados->count(),
            $perPage,
            $pagina,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => request()->query(),
                'pageName' => 'page_pautas',
            ],
        );

        return [
            'turma' => ['id' => $turma->id, 'nome' => $turma->nome],
            'periodo' => 'final',
            'tipo' => 'final',
            'disciplinas' => $disciplinas->map(fn ($d) => [
                'id' => $d['id'],
                'sigla' => $d['sigla'],
                'nome' => $d['nome'],
            ])->values(),
            'resumo' => $this->calcularResumo($alunosCalculados),
            'alunos' => $alunos,
        ];
    }

    private function montarAluno(
        $ta,
        int $numero,
        Collection $disciplinas,
        ?Collection $disciplinasClasseSeguinte = null,
    ): array {
        $notasPorTdp = $ta->notas->groupBy('turma_disciplina_professor_id');

        $disciplinasClasseSeguinte ??= $this->disciplinasNaClasseSeguinte($ta);

        $notas = $disciplinas->mapWithKeys(
            function ($disc) use ($notasPorTdp, $disciplinasClasseSeguinte) {
                $notasDisciplina = collect($disc['tdp_ids'] ?? [$disc['tdp_id']])
                    ->flatMap(fn ($tdpId) => $notasPorTdp->get($tdpId, collect()))
                    ->unique('periodo')
                    ->values();

                $notasTrimestrais = collect([1, 2, 3])
                    ->map(fn (int $periodo) => $notasDisciplina->firstWhere('periodo', $periodo)?->media_trimestral);

                $mediaFinalTrimestral = $notasTrimestrais->contains(fn ($media): bool => $media === null)
                    ? null
                    : round($notasTrimestrais->avg(), 1, PHP_ROUND_HALF_UP);

                if ($mediaFinalTrimestral === null) {
                    $situacaoDisciplina = null;
                } elseif ($mediaFinalTrimestral >= Nota::NOTA_MINIMA_APTO) {
                    $situacaoDisciplina = 'transita';
                } elseif ($disciplinasClasseSeguinte->contains($disc['id'])) {
                    $situacaoDisciplina = 'deficiencia';
                } else {
                    $situacaoDisciplina = 'recurso';
                }

                return [
                    $disc['id'] => [
                        't1' => $this->arredondarNota($notasDisciplina->firstWhere('periodo', 1)?->media_trimestral),
                        't2' => $this->arredondarNota($notasDisciplina->firstWhere('periodo', 2)?->media_trimestral),
                        't3' => $this->arredondarNota($notasDisciplina->firstWhere('periodo', 3)?->media_trimestral),
                        'mf' => $this->arredondarNota($mediaFinalTrimestral),
                        'total_faltas' => $notasDisciplina->whereIn('periodo', [1, 2, 3])->sum('faltas'),
                        'situacao' => $this->resolverSituacao($mediaFinalTrimestral, $situacaoDisciplina),
                    ],
                ];
            }
        );

        if ($notas->isEmpty() || $notas->contains(fn (array $nota): bool => $nota['mf'] === null)) {
            $resultado = 'incompleto';
        } elseif ($notas->contains('situacao', 'recurso')) {
            $resultado = 'recurso';
        } elseif ($notas->contains('situacao', 'deficiencia')) {
            $resultado = 'transita_com_deficiencia';
        } else {
            $resultado = 'transita';
        }

        return [
            'numero' => $numero,
            'aluno_id' => $ta->aluno->id,
            'nome' => $ta->aluno->inscricao?->candidato?->nome,
            'situacao' => $ta->situacao,
            'notas' => $notas,
            'resultado' => $resultado,
            'deficiencias' => $notas->filter(fn ($n) => $n['situacao'] === 'deficiencia')->keys()->values(),
            'disciplinas_recurso' => $notas->where('situacao', 'recurso')->keys()->values(),
        ];
    }

    private function calcularResumo(Collection $alunos): array
    {
        $counts = $alunos->countBy('resultado');

        return [
            'total' => $alunos->count(),
            'transita' => $counts->get('transita', 0),
            'transita_com_deficiencia' => $counts->get('transita_com_deficiencia', 0),
            'recurso' => $counts->get('recurso', 0),
            'reprovados' => $counts->get('reprovado', 0) + $counts->get('reprovado_negativas', 0),
            'EEF' => $counts->get('EEF', 0),
            'incompletos' => $counts->get('incompleto', 0),
        ];
    }
}
