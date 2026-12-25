<?php

namespace App\Imports\Historico;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class PautaFinalReader
{
    /**
     * Mapeamento validado da folha FINAL.
     *
     * @var array<string, array{
     *     nome: string,
     *     mt1: string,
     *     mt2: string,
     *     mt3: string,
     *     mfd: string,
     *     faltas_injustificadas: string
     * }>
     */
    private const DISCIPLINAS = [
        'portugues' => [
            'nome' => 'Língua Portuguesa',
            'mt1' => 'D',
            'mt2' => 'E',
            'mt3' => 'F',
            'mfd' => 'G',
            'faltas_injustificadas' => 'H',
        ],
        'ingles' => [
            'nome' => 'Inglês',
            'mt1' => 'I',
            'mt2' => 'J',
            'mt3' => 'K',
            'mfd' => 'L',
            'faltas_injustificadas' => 'M',
        ],
        'matematica' => [
            'nome' => 'Matemática',
            'mt1' => 'N',
            'mt2' => 'O',
            'mt3' => 'P',
            'mfd' => 'Q',
            'faltas_injustificadas' => 'R',
        ],
        'tlp' => [
            'nome' => 'TLP',
            'mt1' => 'S',
            'mt2' => 'T',
            'mt3' => 'U',
            'mfd' => 'V',
            'faltas_injustificadas' => 'W',
        ],
        'tic' => [
            'nome' => 'TIC',
            'mt1' => 'X',
            'mt2' => 'Y',
            'mt3' => 'Z',
            'mfd' => 'AA',
            'faltas_injustificadas' => 'AB',
        ],
        'oae' => [
            'nome' => 'OAE',
            'mt1' => 'AC',
            'mt2' => 'AD',
            'mt3' => 'AE',
            'mfd' => 'AF',
            'faltas_injustificadas' => 'AG',
        ],
        'base_de_dados' => [
            'nome' => 'Base de Dados',
            'mt1' => 'AJ',
            'mt2' => 'AK',
            'mt3' => 'AL',
            'mfd' => 'AM',
            'faltas_injustificadas' => 'AN',
        ],
        'fai' => [
            'nome' => 'FAI',
            'mt1' => 'AO',
            'mt2' => 'AP',
            'mt3' => 'AQ',
            'mfd' => 'AR',
            'faltas_injustificadas' => 'AS',
        ],
    ];

    /**
     * @return array{
     *     folha_origem: string,
     *     ano_lectivo_lido: ?string,
     *     classe_lida: ?string,
     *     curso_lido: ?string,
     *     sala_lida: ?string,
     *     disciplinas: array<string, array{
     *         nome: string,
     *         colunas: array<string, string>
     *     }>,
     *     alunos: list<array<string, mixed>>,
     *     observacoes_documentais: list<array<string, mixed>>,
     *     anomalias: list<array<string, mixed>>
     * }
     */
    public function ler(string $caminho): array
    {
        if (! is_file($caminho) || ! is_readable($caminho)) {
            throw new InvalidArgumentException(
                "O ficheiro da pauta não existe ou não pode ser lido: {$caminho}"
            );
        }

        $reader = IOFactory::createReaderForFile($caminho);
        $reader->setReadDataOnly(true);

        $workbook = $reader->load($caminho);

        try {
            $folha = $workbook->getSheetByName('FINAL');

            if (! $folha instanceof Worksheet) {
                throw new RuntimeException(
                    'A folha FINAL não foi encontrada no ficheiro.'
                );
            }

            return $this->lerFolha($folha);
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function lerFolha(Worksheet $folha): array
    {
        $anomalias = [];
        $observacoes = [];

        $ano = $this->extrairIdentificacao(
            $this->valorCalculado($folha, 'AT12'),
            'Ano'
        );

        $sala = $this->extrairIdentificacao(
            $this->valorCalculado($folha, 'AT13'),
            'Sala'
        );

        $classe = $this->texto($this->valorCalculado($folha, 'C12'));
        $curso = $this->extrairIdentificacao(
            $this->valorCalculado($folha, 'F13'),
            'CURSO'
        );

        $this->validarCabecalho($folha, $anomalias);

        $alunos = [];
        $nomesEncontrados = [];
        $ultimaLinha = $folha->getHighestDataRow();

        for ($linha = 17; $linha <= $ultimaLinha; $linha++) {
            $numeroOriginal = $this->valorCalculado($folha, "B{$linha}");
            $nomeOriginal = $this->valorCalculado($folha, "C{$linha}");

            $numeroTexto = $this->texto($numeroOriginal);
            $nome = $this->texto($nomeOriginal);

            if (
                $numeroTexto !== null
                && preg_match('/^E\.?\s*E\.?\s*F\b/iu', $numeroTexto) === 1
            ) {
                $observacoes[] = [
                    'linha_origem' => $linha,
                    'tipo' => 'MARCADOR_DOCUMENTAL',
                    'texto' => $numeroTexto,
                    'formula' => $this->formula($folha, "B{$linha}"),
                ];

                break;
            }

            // As linhas de assinaturas não são registos de alunos.
            if ($linha >= 65 && $numeroTexto === null) {
                break;
            }

            if ($numeroTexto === null && $nome === null) {
                continue;
            }

            if ($numeroTexto === null || $nome === null) {
                $anomalias[] = [
                    'tipo' => 'IDENTIFICACAO_INCOMPLETA',
                    'linha_origem' => $linha,
                    'numero_pauta' => $numeroTexto,
                    'aluno_nome_lido' => $nome,
                ];

                continue;
            }

            $chaveNome = mb_strtoupper(
                preg_replace('/\s+/u', ' ', trim($nome)) ?? trim($nome)
            );

            if (isset($nomesEncontrados[$chaveNome])) {
                $anomalias[] = [
                    'tipo' => 'NOME_REPETIDO',
                    'aluno_nome_lido' => $nome,
                    'linhas_origem' => [
                        $nomesEncontrados[$chaveNome],
                        $linha,
                    ],
                ];
            } else {
                $nomesEncontrados[$chaveNome] = $linha;
            }

            $formulaNome = $this->formula($folha, "C{$linha}");

            if ($formulaNome !== null) {
                $this->validarFormulaNome(
                    $formulaNome,
                    $linha,
                    $anomalias
                );
            }

            $disciplinas = [];

            foreach (self::DISCIPLINAS as $chave => $configuracao) {
                $disciplinas[$chave] = [
                    'nome' => $configuracao['nome'],
                    'mt1' => $this->lerCampo(
                        $folha,
                        $configuracao['mt1'],
                        $linha
                    ),
                    'mt2' => $this->lerCampo(
                        $folha,
                        $configuracao['mt2'],
                        $linha
                    ),
                    'mt3' => $this->lerCampo(
                        $folha,
                        $configuracao['mt3'],
                        $linha
                    ),
                    'mfd' => $this->lerCampo(
                        $folha,
                        $configuracao['mfd'],
                        $linha
                    ),
                    'faltas_injustificadas' => $this->lerCampo(
                        $folha,
                        $configuracao['faltas_injustificadas'],
                        $linha
                    ),
                ];

                $mt1 = $disciplinas[$chave]['mt1']['valor'];

                if (
                    is_string($mt1)
                    && mb_strtoupper(trim($mt1)) === 'EEF'
                    && $disciplinas[$chave]['mt2']['valor'] === null
                    && $disciplinas[$chave]['mt3']['valor'] === null
                    && $disciplinas[$chave]['mfd']['valor'] === null
                ) {
                    $anomalias[] = [
                        'tipo' => 'EEF_COMO_ESTADO',
                        'linha_origem' => $linha,
                        'numero_pauta' => $numeroTexto,
                        'disciplina' => $configuracao['nome'],
                        'coluna' => $configuracao['mt1'],
                    ];
                }
            }

            $alunos[] = [
                'linha_origem' => $linha,
                'numero_pauta' => $numeroTexto,
                'numero_pauta_formula' => $this->formula(
                    $folha,
                    "B{$linha}"
                ),
                'aluno_nome_lido' => $nome,
                'aluno_nome_formula' => $formulaNome,
                'disciplinas' => $disciplinas,
                'resultado_final' => $this->lerCampo($folha, 'AT', $linha),
                'quadro_honra' => $this->lerCampo($folha, 'AV', $linha),
            ];
        }

        if ($alunos === []) {
            throw new RuntimeException(
                'A folha FINAL não contém registos de alunos reconhecíveis.'
            );
        }

        $this->validarBlocoSemValores(
            $folha,
            'AH',
            'AI',
            $anomalias
        );

        return [
            'folha_origem' => $folha->getTitle(),
            'ano_lectivo_lido' => $ano,
            'classe_lida' => $classe,
            'curso_lido' => $curso,
            'sala_lida' => $sala,
            'disciplinas' => $this->mapaDisciplinas(),
            'alunos' => $alunos,
            'observacoes_documentais' => $observacoes,
            'anomalias' => $anomalias,
        ];
    }

    /**
     * @param list<array<string, mixed>> $anomalias
     */
    private function validarCabecalho(
        Worksheet $folha,
        array &$anomalias
    ): void {
        $esperados = [
            'B14' => 'Nº',
            'C14' => 'NOME DO ALUNO',
            'D16' => 'MT1',
            'E16' => 'MT2',
            'F16' => 'MT3',
            'G16' => 'MFD',
            'AT15' => 'RESULTADO',
            'AV15' => 'Q.HONRA',
        ];

        foreach ($esperados as $celula => $esperado) {
            $lido = $this->normalizarRotulo(
                $this->valorCalculado($folha, $celula)
            );

            if ($lido !== $this->normalizarRotulo($esperado)) {
                $anomalias[] = [
                    'tipo' => 'CABECALHO_DIVERGENTE',
                    'celula' => $celula,
                    'esperado' => $esperado,
                    'lido' => $this->texto(
                        $this->valorCalculado($folha, $celula)
                    ),
                ];
            }
        }
    }

    /**
     * @return array<string, array{nome: string, colunas: array<string, string>}>
     */
    private function mapaDisciplinas(): array
    {
        $resultado = [];

        foreach (self::DISCIPLINAS as $chave => $configuracao) {
            $resultado[$chave] = [
                'nome' => $configuracao['nome'],
                'colunas' => [
                    'mt1' => $configuracao['mt1'],
                    'mt2' => $configuracao['mt2'],
                    'mt3' => $configuracao['mt3'],
                    'mfd' => $configuracao['mfd'],
                    'faltas_injustificadas' => $configuracao['faltas_injustificadas'],
                ],
            ];
        }

        return $resultado;
    }

    /**
     * @return array{valor: int|float|string|null, formula: ?string}
     */
    private function lerCampo(
        Worksheet $folha,
        string $coluna,
        int $linha
    ): array {
        $referencia = $coluna.$linha;
        $valor = $this->valorCalculado($folha, $referencia);

        if (is_string($valor)) {
            $valor = trim($valor);
            $valor = $valor === '' ? null : $valor;
        } elseif (is_numeric($valor)) {
            $valor = (float) $valor;
        } else {
            $valor = null;
        }

        return [
            'valor' => $valor,
            'formula' => $this->formula($folha, $referencia),
        ];
    }

    private function valorCalculado(
        Worksheet $folha,
        string $referencia
    ): mixed {
        try {
            return $folha->getCell($referencia)->getCalculatedValue();
        } catch (Throwable) {
            return $folha->getCell($referencia)->getValue();
        }
    }

    private function formula(
        Worksheet $folha,
        string $referencia
    ): ?string {
        $valor = $folha->getCell($referencia)->getValue();

        return is_string($valor) && str_starts_with($valor, '=')
            ? $valor
            : null;
    }

    private function texto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $texto = trim((string) $valor);

        return $texto === '' ? null : $texto;
    }

    private function extrairIdentificacao(
        mixed $valor,
        string $rotulo
    ): ?string {
        $texto = $this->texto($valor);

        if ($texto === null) {
            return null;
        }

        if (
            preg_match(
                '/'.preg_quote($rotulo, '/').'\s*:\s*(.+)$/iu',
                $texto,
                $matches
            ) === 1
        ) {
            return trim($matches[1]);
        }

        return $texto;
    }

    private function normalizarRotulo(mixed $valor): string
    {
        $texto = mb_strtoupper(trim((string) $valor));
        $texto = str_replace(
            ['Á', 'À', 'Â', 'Ã', 'É', 'Ê', 'Í', 'Ó', 'Ô', 'Õ', 'Ú', 'Ç'],
            ['A', 'A', 'A', 'A', 'E', 'E', 'I', 'O', 'O', 'O', 'U', 'C'],
            $texto
        );

        return preg_replace('/[^A-Z0-9]/', '', $texto) ?? '';
    }

    /**
     * @param list<array<string, mixed>> $anomalias
     */
    private function validarFormulaNome(
        string $formula,
        int $linha,
        array &$anomalias
    ): void {
        if (
            preg_match(
                '/^=\s*[\'"]?L\.POR[\'"]?!\$?B\$?(\d+)$/iu',
                trim($formula),
                $matches
            ) !== 1
        ) {
            $anomalias[] = [
                'tipo' => 'FORMULA_NOME_NAO_RECONHECIDA',
                'linha_origem' => $linha,
                'formula' => $formula,
            ];

            return;
        }

        $linhaReferenciada = (int) $matches[1];
        $linhaEsperada = $linha - 6;

        if ($linhaReferenciada !== $linhaEsperada) {
            $anomalias[] = [
                'tipo' => 'FORMULA_NOME_FORA_DA_SEQUENCIA',
                'linha_origem' => $linha,
                'formula' => $formula,
                'linha_referenciada' => $linhaReferenciada,
                'linha_referenciada_esperada' => $linhaEsperada,
            ];
        }
    }

    /**
     * @param list<array<string, mixed>> $anomalias
     */
    private function validarBlocoSemValores(
        Worksheet $folha,
        string $colunaInicial,
        string $colunaFinal,
        array &$anomalias
    ): void {
        $temValores = false;

        for ($linha = 17; $linha <= min(64, $folha->getHighestDataRow()); $linha++) {
            foreach ([$colunaInicial, $colunaFinal] as $coluna) {
                if ($this->valorCalculado($folha, "{$coluna}{$linha}") !== null
                    && $this->texto($this->valorCalculado($folha, "{$coluna}{$linha}")) !== null
                ) {
                    $temValores = true;
                    break 2;
                }
            }
        }

        if (! $temValores) {
            $anomalias[] = [
                'tipo' => 'BLOCO_SEM_VALORES',
                'colunas' => [$colunaInicial, $colunaFinal],
                'descricao' => 'O bloco B.D.R.C. não apresenta valores nos registos de alunos.',
            ];
        }
    }
}
