<?php

namespace App\Services\Tenant;

use App\Models\Tenant\ConselhoNotaDecisao;
use App\Models\Tenant\Nota;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ConselhoNotaService
{
    private const CAMPOS_TRIMESTRAIS = [
        'mac',
        'nota_prova_professor',
        'nota_prova_trimestral',
        'faltas',
    ];

    private const CAMPO_RECURSO = [
        'media_trimestral',
    ];

    /**
     * Altera campos de uma única nota.
     *
     * Cada campo origina uma decisão individual.
     */
    public function alterarNota(
        Nota $nota,
        array $alteracoes,
        string $motivo,
        User $actor
    ): Collection {
        return $this->processarOperacao(
            [
                [
                    'nota_id' => $nota->getKey(),
                    'alteracoes' => $alteracoes,
                ],
            ],
            $motivo,
            $actor
        );
    }

    /**
     * Altera várias notas pertencentes ao mesmo aluno.
     *
     * Formato:
     * [
     *     'nota-uuid-1' => ['mac' => 12],
     *     'nota-uuid-2' => ['nota_prova_professor' => 14],
     * ]
     */
    public function alterarNotasDoAluno(
        TurmaAluno $turmaAluno,
        array $alteracoesPorNota,
        string $motivo,
        User $actor
    ): Collection {
        $operacoes = [];

        foreach ($alteracoesPorNota as $notaId => $alteracoes) {
            $operacoes[] = [
                'nota_id' => (string) $notaId,
                'alteracoes' => $alteracoes,
            ];
        }

        return $this->processarOperacao(
            $operacoes,
            $motivo,
            $actor,
            (string) $turmaAluno->getKey()
        );
    }

    /**
     * Altera notas de vários alunos numa única operação.
     *
     * Formato:
     * [
     *     [
     *         'nota_id' => 'nota-uuid-1',
     *         'alteracoes' => ['mac' => 12],
     *     ],
     *     [
     *         'nota_id' => 'nota-uuid-2',
     *         'alteracoes' => ['faltas' => 0],
     *     ],
     * ]
     */
    public function alterarNotasEmLote(
        array $operacoes,
        string $motivo,
        User $actor
    ): Collection {
        return $this->processarOperacao(
            $operacoes,
            $motivo,
            $actor
        );
    }

    /**
     * Motor transaccional comum às três modalidades.
     */
    private function processarOperacao(
        array $operacoes,
        string $motivo,
        User $actor,
        ?string $turmaAlunoEsperadaId = null
    ): Collection {
        Validator::make(
            [
                'motivo' => $motivo,
                'operacoes' => $operacoes,
            ],
            [
                'motivo' => ['required', 'string', 'min:5', 'max:5000'],
                'operacoes' => ['required', 'array', 'min:1'],
            ]
        )->validate();

        $this->validarEstruturaOperacoes($operacoes);

        // Ordem determinística de bloqueio para reduzir deadlocks.
        usort(
            $operacoes,
            fn (array $a, array $b): int =>
                strcmp($a['nota_id'], $b['nota_id'])
        );

        $operacaoId = (string) Str::uuid();

        return DB::transaction(function () use (
            $operacoes,
            $motivo,
            $actor,
            $operacaoId,
            $turmaAlunoEsperadaId
        ): Collection {
            $decisoes = new Collection();

            foreach ($operacoes as $operacao) {
                $nota = Nota::query()
                    ->lockForUpdate()
                    ->findOrFail($operacao['nota_id']);

                Gate::forUser($actor)->authorize(
                    'conselhoNotas.approve',
                    $nota
                );

                $this->validarVinculosDaNota(
                    $nota,
                    $turmaAlunoEsperadaId
                );

                $this->validarCamposDoPeriodo(
                    (int) $nota->periodo,
                    $operacao['alteracoes']
                );

                foreach ($operacao['alteracoes'] as $campo => $valorNovo) {
                    $this->validarValor($campo, $valorNovo);

                    $valorAnterior = $this->resolverValorActual(
                        $nota,
                        $campo
                    );

                    if ($this->valoresIguais($valorAnterior, $valorNovo)) {
                        throw ValidationException::withMessages([
                            $campo => [
                                "O campo {$campo} já contém esse valor.",
                            ],
                        ]);
                    }

                    $decisao = new ConselhoNotaDecisao();

                    $decisao->nota_id = $nota->getKey();
                    $decisao->turma_aluno_id = $nota->turma_aluno_id;
                    $decisao->turma_disciplina_professor_id =
                        $nota->turma_disciplina_professor_id;

                    $decisao->periodo = $nota->periodo;
                    $decisao->campo = $campo;

                    $decisao->valor_anterior = [
                        'valor' => $valorAnterior,
                    ];

                    $decisao->valor_aprovado = [
                        'valor' => $valorNovo,
                    ];

                    $ultimaSequencia = ConselhoNotaDecisao::query()
                        ->where('nota_id', $nota->getKey())
                        ->where('campo', $campo)
                        ->max('sequencia');

                    $decisao->sequencia = ((int) $ultimaSequencia) + 1;

                    $decisao->motivo = $motivo;
                    $decisao->tipo = 'alteracao';
                    $decisao->decisao_origem_id = null;
                    $decisao->operacao_id = $operacaoId;
                    $decisao->user_id = $actor->getKey();

                    $decisao->save();

                    $decisoes->push($decisao);
                }
            }

            return $decisoes;
        });
    }

    /**
     * Reverte a última alteração de um campo sem modificar o histórico.
     */
    public function reverterDecisao(
        string $decisaoId,
        string $motivo,
        User $actor
    ): ConselhoNotaDecisao {
        Validator::make(
            ['motivo' => $motivo],
            ['motivo' => ['required', 'string', 'min:5', 'max:5000']]
        )->validate();

        // Consulta inicial apenas para identificar a nota a bloquear.
        $decisaoInicial = ConselhoNotaDecisao::query()
            ->findOrFail($decisaoId);

        return DB::transaction(function () use (
            $decisaoId,
            $decisaoInicial,
            $motivo,
            $actor
        ): ConselhoNotaDecisao {
            // Manter a mesma ordem de bloqueio usada nas alterações.
            $nota = Nota::query()
                ->lockForUpdate()
                ->findOrFail($decisaoInicial->nota_id);

            $decisao = ConselhoNotaDecisao::query()
                ->whereKey($decisaoId)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize(
                'conselhoNotas.reverse',
                $decisao
            );

            if ($decisao->tipo !== 'alteracao') {
                throw ValidationException::withMessages([
                    'decisao' => [
                        'Só é possível reverter uma decisão de alteração.',
                    ],
                ]);
            }

            $ultimaDecisao = ConselhoNotaDecisao::query()
                ->where('nota_id', $nota->getKey())
                ->where('campo', $decisao->campo)
                ->orderByDesc('sequencia')
                ->lockForUpdate()
                ->first();

            if (
                ! $ultimaDecisao
                || (string) $ultimaDecisao->getKey()
                    !== (string) $decisao->getKey()
            ) {
                throw ValidationException::withMessages([
                    'decisao' => [
                        'Só é possível reverter a alteração mais recente deste campo.',
                    ],
                ]);
            }

            $jaRevertida = ConselhoNotaDecisao::query()
                ->where('decisao_origem_id', $decisao->getKey())
                ->exists();

            if ($jaRevertida) {
                throw ValidationException::withMessages([
                    'decisao' => [
                        'Esta decisão já foi revertida.',
                    ],
                ]);
            }

            $valorAnteriorOriginal = $decisao->valor_anterior;

            if (
                ! is_array($valorAnteriorOriginal)
                || ! array_key_exists('valor', $valorAnteriorOriginal)
            ) {
                throw ValidationException::withMessages([
                    'historico' => [
                        'A decisão original não possui um valor anterior válido.',
                    ],
                ]);
            }

            $valorActual = $this->resolverValorActual(
                $nota,
                $decisao->campo
            );

            $valorAprovadoOriginal = $decisao->valor_aprovado['valor'] ?? null;

            if (! $this->valoresIguais(
                $valorActual,
                $valorAprovadoOriginal
            )) {
                throw ValidationException::withMessages([
                    'historico' => [
                        'O valor actual não corresponde à decisão que se pretende reverter.',
                    ],
                ]);
            }

            $ultimaSequencia = ConselhoNotaDecisao::query()
                ->where('nota_id', $nota->getKey())
                ->where('campo', $decisao->campo)
                ->max('sequencia');

            $reversao = new ConselhoNotaDecisao();

            $reversao->nota_id = $decisao->nota_id;
            $reversao->turma_aluno_id = $decisao->turma_aluno_id;
            $reversao->turma_disciplina_professor_id =
                $decisao->turma_disciplina_professor_id;

            $reversao->periodo = $decisao->periodo;
            $reversao->campo = $decisao->campo;
            $reversao->sequencia = ((int) $ultimaSequencia) + 1;

            $reversao->valor_anterior = [
                'valor' => $valorActual,
            ];

            $reversao->valor_aprovado = [
                'valor' => $valorAnteriorOriginal['valor'],
            ];

            $reversao->motivo = $motivo;
            $reversao->tipo = 'reversao';
            $reversao->decisao_origem_id = $decisao->getKey();
            $reversao->operacao_id = (string) Str::uuid();
            $reversao->user_id = $actor->getKey();

            $reversao->save();

            return $reversao;
        }, 3);
    }

    /**
     * Impede estruturas incompletas ou notas repetidas na mesma operação.
     */
    private function validarEstruturaOperacoes(array $operacoes): void
    {
        $notasProcessadas = [];

        foreach ($operacoes as $indice => $operacao) {
            if (
                ! is_array($operacao)
                || ! isset($operacao['nota_id'])
                || ! is_string($operacao['nota_id'])
                || $operacao['nota_id'] === ''
                || ! isset($operacao['alteracoes'])
                || ! is_array($operacao['alteracoes'])
                || $operacao['alteracoes'] === []
            ) {
                throw new InvalidArgumentException(
                    "Estrutura inválida na operação {$indice}."
                );
            }

            if (isset($notasProcessadas[$operacao['nota_id']])) {
                throw new InvalidArgumentException(
                    'A mesma nota não pode aparecer duas vezes na operação.'
                );
            }

            $notasProcessadas[$operacao['nota_id']] = true;
        }
    }

    /**
     * Confirma que a nota pertence ao aluno e à turma correctos.
     */
    private function validarVinculosDaNota(
        Nota $nota,
        ?string $turmaAlunoEsperadaId
    ): void {
        $turmaAluno = $nota->turmaAluno;
        $turmaDisciplinaProfessor = $nota->turmaDisciplinaProfessor;

        if (! $turmaAluno || ! $turmaDisciplinaProfessor) {
            throw ValidationException::withMessages([
                'nota' => [
                    'A nota não possui todos os vínculos académicos necessários.',
                ],
            ]);
        }

        if (
            (string) $turmaAluno->turma_id
            !== (string) $turmaDisciplinaProfessor->turma_id
        ) {
            throw ValidationException::withMessages([
                'nota' => [
                    'O aluno e a disciplina não pertencem à mesma turma.',
                ],
            ]);
        }

        if (
            $turmaAlunoEsperadaId !== null
            && (string) $turmaAluno->getKey() !== $turmaAlunoEsperadaId
        ) {
            throw ValidationException::withMessages([
                'nota' => [
                    'Uma das notas não pertence ao aluno indicado.',
                ],
            ]);
        }
    }

    /**
     * Aplica a whitelist de campos conforme o período.
     */
    private function validarCamposDoPeriodo(
        int $periodo,
        array $alteracoes
    ): void {
        $camposPermitidos = match ($periodo) {
            1, 2, 3 => self::CAMPOS_TRIMESTRAIS,
            4 => self::CAMPO_RECURSO,
            default => [],
        };

        if ($camposPermitidos === []) {
            throw ValidationException::withMessages([
                'periodo' => [
                    'O período indicado não permite decisões do Conselho.',
                ],
            ]);
        }

        $camposRecebidos = array_keys($alteracoes);

        foreach ($camposRecebidos as $campo) {
            if (! is_string($campo) || $campo === '') {
                throw ValidationException::withMessages([
                    'campos' => [
                        'Todos os campos recebidos devem ter nomes válidos.',
                    ],
                ]);
            }
        }

        $camposInvalidos = array_diff(
            $camposRecebidos,
            $camposPermitidos
        );

        if ($camposInvalidos !== []) {
            throw ValidationException::withMessages([
                'campos' => [
                    'Existem campos não autorizados para este período: '
                    . implode(', ', $camposInvalidos),
                ],
            ]);
        }
    }

    /**
     * Valida valores numéricos sem alterar o modelo Nota.
     */
    private function validarValor(string $campo, mixed $valor): void
    {
        $regras = $campo === 'faltas'
            ? ['required', 'integer', 'min:0']
            : ['required', 'numeric', 'between:0,20', 'decimal:0,1'];

        Validator::make(
            ['valor' => $valor],
            ['valor' => $regras]
        )->validate();
    }

    /**
     * Obtém o último valor oficial: original + decisões posteriores.
     */
    private function resolverValorActual(
        Nota $nota,
        string $campo
    ): mixed {
        $valor = $nota->getAttribute($campo);

        $decisoes = ConselhoNotaDecisao::query()
            ->where('nota_id', $nota->getKey())
            ->where('campo', $campo)
            ->orderBy('sequencia')
            ->lockForUpdate()
            ->get();

        $sequenciaEsperada = 1;

        foreach ($decisoes as $decisao) {
            if ((int) $decisao->sequencia !== $sequenciaEsperada) {
                throw ValidationException::withMessages([
                    'historico' => [
                        "Sequência inconsistente no histórico do campo {$campo}.",
                    ],
                ]);
            }

            $valorAnteriorRegistado =
                $decisao->valor_anterior['valor'] ?? null;

            if (! $this->valoresIguais($valor, $valorAnteriorRegistado)) {
                throw ValidationException::withMessages([
                    'historico' => [
                        "O valor anterior da decisão {$decisao->getKey()} "
                        . "não corresponde ao valor reconstruído do campo {$campo}.",
                    ],
                ]);
            }

            if (
                ! is_array($decisao->valor_aprovado)
                || ! array_key_exists('valor', $decisao->valor_aprovado)
            ) {
                throw ValidationException::withMessages([
                    'historico' => [
                        "A decisão {$decisao->getKey()} não possui um valor aprovado válido.",
                    ],
                ]);
            }

            $valor = $decisao->valor_aprovado['valor'];
            $sequenciaEsperada++;
        }

        return $valor;
    }

    private function valoresIguais(
        mixed $valorAnterior,
        mixed $valorNovo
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
