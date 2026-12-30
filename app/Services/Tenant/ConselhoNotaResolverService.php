<?php

namespace App\Services\Tenant;

use App\Models\Tenant\ConselhoNotaDecisao;
use App\Models\Tenant\Nota;
use App\Models\Tenant\TurmaAluno;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ConselhoNotaResolverService
{
    public function __construct(
        private readonly CalculoNotaService $calculoNotaService,
    ) {}

    /**
     * Devolve uma cópia do aluno com as notas oficiais do Conselho.
     *
     * As notas originais e os respectivos modelos nunca são modificados
     * nem persistidos por este serviço.
     */
    public function resolver(TurmaAluno $turmaAluno): TurmaAluno
    {
        $turmaAluno->loadMissing([
            'notas.turmaDisciplinaProfessor.classeTurnoDisciplina.disciplina',
        ]);

        /** @var Collection<int, Nota> $notasOriginais */
        $notasOriginais = $turmaAluno->notas;

        /** @var Collection<int, Nota> $notasOficiais */
        $notasOficiais = $notasOriginais->map(
            fn (Nota $nota): Nota => clone $nota
        );

        $alunoOficial = clone $turmaAluno;

        if ($notasOficiais->isEmpty()) {
            return $alunoOficial->setRelation('notas', $notasOficiais);
        }

        $notasPorId = $notasOficiais->keyBy(
            fn (Nota $nota): string => (string) $nota->getKey()
        );

        $decisoes = ConselhoNotaDecisao::query()
            ->whereIn('nota_id', $notasPorId->keys())
            ->orderBy('nota_id')
            ->orderBy('campo')
            ->orderBy('sequencia')
            ->get();

        $disciplinasAfetadas = $decisoes
            ->filter(function (
                ConselhoNotaDecisao $decisao
            ) use ($notasPorId): bool {
                $nota = $notasPorId->get((string) $decisao->nota_id);

                return $nota !== null
                    && in_array((int) $nota->periodo, [1, 2, 3], true);
            })
            ->map(function (
                ConselhoNotaDecisao $decisao
            ) use ($notasPorId): string {
                return (string) $notasPorId
                    ->get((string) $decisao->nota_id)
                    ->turma_disciplina_professor_id;
            })
            ->unique()
            ->values()
            ->all();

        $this->aplicarDecisoes($notasPorId, $decisoes);

        $this->recalcularNotas(
            $notasOficiais,
            $disciplinasAfetadas,
        );

        return $alunoOficial->setRelation('notas', $notasOficiais);
    }

    /**
     * Reconstrói os valores oficiais através da cadeia imutável de decisões.
     */
    private function aplicarDecisoes(
        Collection $notasPorId,
        Collection $decisoes,
    ): void {
        $grupos = $decisoes->groupBy(
            fn (ConselhoNotaDecisao $decisao): string =>
                $decisao->nota_id . '|' . $decisao->campo
        );

        foreach ($grupos as $grupo) {
            /** @var ConselhoNotaDecisao $primeira */
            $primeira = $grupo->first();

            $nota = $notasPorId->get((string) $primeira->nota_id);

            if (! $nota instanceof Nota) {
                throw ValidationException::withMessages([
                    'historico' => [
                        'Foi encontrada uma decisão sem nota correspondente.',
                    ],
                ]);
            }

            $campo = (string) $primeira->campo;
            $periodo = (int) $nota->periodo;

            $camposPermitidos = match ($periodo) {
                1, 2, 3 => [
                    'mac',
                    'nota_prova_professor',
                    'nota_prova_trimestral',
                    'faltas',
                ],
                4 => [
                    'media_trimestral',
                ],
                default => [],
            };

            if (! in_array($campo, $camposPermitidos, true)) {
                throw ValidationException::withMessages([
                    'historico' => [
                        "O campo {$campo} não é permitido para o período {$periodo}.",
                    ],
                ]);
            }

            $valor = $nota->getAttribute($campo);
            $sequenciaEsperada = 1;

            foreach ($grupo as $decisao) {
                if ((int) $decisao->sequencia !== $sequenciaEsperada) {
                    throw ValidationException::withMessages([
                        'historico' => [
                            "Sequência inconsistente no histórico do campo {$campo}.",
                        ],
                    ]);
                }

                if (
                    ! is_array($decisao->valor_anterior)
                    || ! array_key_exists('valor', $decisao->valor_anterior)
                ) {
                    throw ValidationException::withMessages([
                        'historico' => [
                            "A decisão {$decisao->getKey()} não possui valor anterior válido.",
                        ],
                    ]);
                }

                if (
                    ! is_array($decisao->valor_aprovado)
                    || ! array_key_exists('valor', $decisao->valor_aprovado)
                ) {
                    throw ValidationException::withMessages([
                        'historico' => [
                            "A decisão {$decisao->getKey()} não possui valor aprovado válido.",
                        ],
                    ]);
                }

                $valorAnterior = $decisao->valor_anterior['valor'];

                if (! $this->valoresIguais($valor, $valorAnterior)) {
                    throw ValidationException::withMessages([
                        'historico' => [
                            "O valor anterior da decisão {$decisao->getKey()} "
                            . 'não corresponde à cadeia reconstruída.',
                        ],
                    ]);
                }

                $valor = $decisao->valor_aprovado['valor'];

                $sequenciaEsperada++;
            }

            $nota->setAttribute($campo, $valor);
        }
    }

    /**
     * Recalcula os campos derivados exclusivamente nas cópias em memória.
     */
    private function recalcularNotas(
        Collection $notas,
        array $disciplinasAfetadas,
    ): void {
        if ($disciplinasAfetadas === []) {
            return;
        }

        $notasAfetadas = $notas->filter(
            fn (Nota $nota): bool => in_array(
                (string) $nota->turma_disciplina_professor_id,
                $disciplinasAfetadas,
                true
            )
        );

        foreach ($notasAfetadas as $nota) {
            $periodo = (int) $nota->periodo;

            if (in_array($periodo, [1, 2, 3], true)) {
                $mac = $nota->mac === null
                    ? null
                    : (float) $nota->mac;

                $npp = $nota->nota_prova_professor === null
                    ? null
                    : (float) $nota->nota_prova_professor;

                $npt = $nota->nota_prova_trimestral === null
                    ? null
                    : (float) $nota->nota_prova_trimestral;

                $media = $this->calculoNotaService
                    ->calcularMediaTrimestral($mac, $npp, $npt);

                $nota->media_trimestral = $media;

                $nota->situacao_trimestral =
                    $this->calculoNotaService->situacaoTrimestral(
                        $media,
                        (int) ($nota->faltas ?? 0),
                    );
            }

            if ($periodo === 4) {
                // A média do período 4 representa a nota de recurso.
                // Não deve ser recalculada como uma média trimestral.
                $nota->situacao_trimestral = null;
                $nota->situacao_anual = null;
            }
        }

        $notasPorDisciplina = $notasAfetadas
            ->filter(
                fn (Nota $nota): bool =>
                    in_array((int) $nota->periodo, [1, 2, 3], true)
            )
            ->groupBy('turma_disciplina_professor_id');

        foreach ($notasPorDisciplina as $notasDisciplina) {
            $porPeriodo = $notasDisciplina->keyBy(
                fn (Nota $nota): int => (int) $nota->periodo
            );

            $temTresTrimestres = collect([1, 2, 3])->every(
                fn (int $periodo): bool =>
                    isset($porPeriodo[$periodo])
                    && $porPeriodo[$periodo]->media_trimestral !== null
            );

            if (! $temTresTrimestres) {
                continue;
            }

            $mediaFinal = $this->calculoNotaService->calcularMediaFinal(
                (float) $porPeriodo[1]->media_trimestral,
                (float) $porPeriodo[2]->media_trimestral,
                (float) $porPeriodo[3]->media_trimestral,
            );

            $temEEF = $notasDisciplina->contains(
                fn (Nota $nota): bool =>
                    $nota->situacao_trimestral === 'EEF'
            );

            $situacaoAnual = $this->calculoNotaService->situacaoAnual(
                $mediaFinal,
                $temEEF,
            );

            foreach ($notasDisciplina as $nota) {
                $nota->media_final = $mediaFinal;

                $nota->situacao_anual = (int) $nota->periodo === 3
                    ? $situacaoAnual
                    : null;
            }
        }
    }

    /**
     * Compara valores numéricos sem depender do tipo devolvido pelo banco.
     */
    private function valoresIguais(
        mixed $valorAnterior,
        mixed $valorNovo,
    ): bool {
        if ($valorAnterior === null || $valorNovo === null) {
            return $valorAnterior === $valorNovo;
        }

        if (is_numeric($valorAnterior) && is_numeric($valorNovo)) {
            return (float) $valorAnterior === (float) $valorNovo;
        }

        return $valorAnterior === $valorNovo;
    }
}
