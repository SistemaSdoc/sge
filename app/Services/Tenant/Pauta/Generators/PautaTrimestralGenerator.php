<?php

namespace App\Services\Tenant\Pauta\Generators;

use App\Models\Tenant\Nota;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Services\Tenant\Pauta\Concerns\CarregaDisciplinas;
use App\Services\Tenant\Pauta\Concerns\ResolveSituacaoNota;
use App\Services\Tenant\ConselhoNotaResolverService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PautaTrimestralGenerator
{
    use CarregaDisciplinas, ResolveSituacaoNota;

    public function __construct(
        private readonly int $periodo,
        private readonly ConselhoNotaResolverService $conselhoNotaResolver,
    ) {}

    public function gerar(Turma $turma, int $perPage = 20, ?string $filtro = null): array
    {
        $disciplinas = $this->carregarDisciplinas($turma);

        $turmaAlunos = TurmaAluno::with([
            'aluno.inscricao.candidato:id,nome',
            'notas' => fn ($q) => $q->where('periodo', $this->periodo),
        ])
            ->select('turma_aluno.*')
            ->join('alunos', 'alunos.id', '=', 'turma_aluno.aluno_id')
            ->join('inscricoes', 'inscricoes.id', '=', 'alunos.inscricao_id')
            ->join('candidatos', 'candidatos.id', '=', 'inscricoes.candidato_id')
            ->where('turma_aluno.turma_id', $turma->id)
            ->whereHas('aluno', fn ($query) => $query->inscricaoNaoCancelada())
            ->where('turma_aluno.activo', true)
            ->orderBy('candidatos.nome')
            ->orderBy('turma_aluno.id')
            ->get();

        $alunosCalculados = $turmaAlunos
            ->map(fn ($ta, int $index) => $this->montarAluno(
                $this->conselhoNotaResolver->resolver($ta),
                $index + 1,
                $disciplinas,
            ));

        $alunosFiltrados = $filtro
            ? $alunosCalculados->filter(function (array $aluno) use ($filtro): bool {
                $notas = collect($aluno['notas']);

                return match ($filtro) {
                    'sem_notas' => $notas->contains(
                        fn ($nota) => $nota['media'] === null
                    ),
                    'APTO' => $notas->isNotEmpty()
                        && $notas->every(fn ($nota) => $nota['situacao'] === 'APTO'),
                    'N/APTO' => $notas->contains(
                        fn ($nota) => $nota['situacao'] === 'N/APTO'
                    ) && ! $notas->contains(
                        fn ($nota) => $nota['situacao'] === null
                    ),
                    default => $notas->contains(
                        fn ($nota) => $nota['situacao'] === $filtro
                    ),
                };
            })->values()
            : $alunosCalculados->values();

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
            'periodo' => $this->periodo,
            'tipo' => 'trimestral',
            'disciplinas' => $disciplinas->map(fn ($d) => [
                'id' => $d['id'],
                'sigla' => $d['sigla'],
                'nome' => $d['nome'],
            ])->values(),
            'resumo' => $this->calcularResumo($alunosCalculados),
            'alunos' => $alunos,
        ];
    }

    private function montarAluno($ta, int $numero, Collection $disciplinas): array
    {
        $notasPorTdp = $ta->notas->groupBy('turma_disciplina_professor_id');
        $totalDisciplinas = $disciplinas->count();

        $notas = $disciplinas->mapWithKeys(function ($disc) use ($notasPorTdp) {
            $nota = $notasPorTdp
                ->get($disc['tdp_id'], collect())
                ->firstWhere('periodo', $this->periodo);

            return [
                $disc['id'] => [
                    'media' => $this->arredondarNota($nota?->media_trimestral),
                    'faltas' => $nota?->faltas,
                    'situacao' => $this->resolverSituacao($nota?->media_trimestral, $nota?->situacao_trimestral),
                ],
            ];
        });

        $resultado = $this->resolverResultadoTrimestral($notas, $totalDisciplinas);

        return [
            'numero' => $numero,
            'aluno_id' => $ta->aluno?->id,
            'nome' => $ta->aluno?->inscricao?->candidato?->nome,
            'situacao' => $ta->situacao,
            'notas' => $notas,
            'resultado' => $resultado,
        ];
    }

    private function calcularResumo(Collection $alunos): array
    {
        $resumo = ['apto' => 0, 'nao_apto' => 0, 'EEF' => 0, 'incompletos' => 0];

        foreach ($alunos as $aluno) {
            match ($aluno['resultado']) {
                'APTO' => $resumo['apto']++,
                'N/APTO' => $resumo['nao_apto']++,
                'EEF' => $resumo['EEF']++,
                default => $resumo['incompletos']++,
            };
        }

        return $resumo;
    }

    private function resolverResultadoTrimestral(Collection $notas, int $totalDisciplinas): string
    {
        $lancadas = $notas->filter(fn ($n) => $n['media'] !== null);

        if ($lancadas->isEmpty()) {
            return '';
        }

        if ($lancadas->count() < $totalDisciplinas) {
            return 'INCOMPLETO';
        }

        // EEF tem prioridade
        if ($notas->contains(fn ($n) => $n['situacao'] === 'EEF')) {
            return 'EEF';
        }

        $mediaGeral = round($lancadas->avg('media'), 1, PHP_ROUND_HALF_UP);

        return $mediaGeral >= 10 ? 'APTO' : 'N/APTO';
    }
}
