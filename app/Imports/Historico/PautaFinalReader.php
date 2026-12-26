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
     * Folhas e colunas reais das pautas individuais.
     *
     * As colunas são comuns às sete folhas com cabeçalho A/B.
     * Base de Dados utiliza B/C para número/nome.
     *
     * @var array<string, array<string, string>>
     */
    private const DISCIPLINAS = [
        'portugues' => [
            'nome' => 'Língua Portuguesa',
            'folha' => 'L.POR',
        ],
        'ingles' => [
            'nome' => 'Inglês',
            'folha' => 'INGL',
        ],
        'matematica' => [
            'nome' => 'Matemática',
            'folha' => 'MATE',
        ],
        'tlp' => [
            'nome' => 'TLP',
            'folha' => 'TLP',
        ],
        'tic' => [
            'nome' => 'TIC',
            'folha' => 'TIC',
        ],
        'oae' => [
            'nome' => 'OAE',
            'folha' => 'OAE',
        ],
        'base_de_dados' => [
            'nome' => 'Base de Dados',
            'folha' => 'BD',
        ],
        'fai' => [
            'nome' => 'FAI',
            'folha' => 'FAI',
        ],
    ];

    private const LINHA_INICIAL_ALUNOS = 11;

    private const COLUNAS_NOTAS = [
        'mac1' => 'D',
        'npp1' => 'E',
        'npt1' => 'F',
        'mt1' => 'G',
        'fi1' => 'H',

        'mac2' => 'I',
        'npp2' => 'J',
        'npt2' => 'K',
        'mt2' => 'L',
        'fi2' => 'M',

        'mac3' => 'N',
        'npp3' => 'O',
        'npt3' => 'P',
        'mt3' => 'Q',

        'mfd' => 'R',
        'fi_anual' => 'S',
        'resultado_disciplina' => 'T',
    ];

    /**
     * @return array<string, mixed>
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
            $final = $workbook->getSheetByName('FINAL');
            $referencia = $workbook->getSheetByName('L.POR');

            if (! $final instanceof Worksheet) {
                throw new RuntimeException(
                    'A folha FINAL não foi encontrada no ficheiro.'
                );
            }

            if (! $referencia instanceof Worksheet) {
                throw new RuntimeException(
                    'A folha L.POR não foi encontrada. Não é possível construir a referência dos alunos.'
                );
            }

            $anomalias = [];
            $observacoes = [];

            $alunosReferencia = $this->lerAlunosReferencia(
                $referencia,
                $anomalias
            );

            $dadosDisciplinas = $this->lerDisciplinas(
                $workbook,
                $alunosReferencia,
                $anomalias
            );

            return $this->lerFolhaFinal(
                $final,
                $alunosReferencia,
                $dadosDisciplinas,
                $anomalias,
                $observacoes
            );
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    /**
     * Constrói a lista canónica de alunos a partir de L.POR.
     *
     * @param list<array<string, mixed>> $anomalias
     * @return array<string, array<string, mixed>>
     */
    private function lerAlunosReferencia(
        Worksheet $folha,
        array &$anomalias
    ): array {
        $alunos = [];

        for (
            $linha = self::LINHA_INICIAL_ALUNOS;
            $linha <= $folha->getHighestDataRow();
            $linha++
        ) {
            $numero = $this->normalizarNumero(
                $this->valorCalculado($folha, "A{$linha}")
            );

            $nome = $this->texto(
                $this->valorCalculado($folha, "B{$linha}")
            );

            // Ignora linhas vazias e assinaturas.
            if ($numero === null && $nome === null) {
                continue;
            }

            if ($numero === null || $nome === null) {
                $anomalias[] = [
                    'tipo' => 'REFERENCIA_ALUNO_INCOMPLETA',
                    'folha' => $folha->getTitle(),
                    'linha_origem' => $linha,
                    'numero_pauta' => $numero,
                    'nome' => $nome,
                ];

                continue;
            }

            if (isset($alunos[$numero])) {
                $anomalias[] = [
                    'tipo' => 'NUMERO_PAUTA_REPETIDO_NA_REFERENCIA',
                    'folha' => $folha->getTitle(),
                    'numero_pauta' => $numero,
                    'linhas_origem' => [
                        $alunos[$numero]['linha_origem'],
                        $linha,
                    ],
                ];

                continue;
            }

            $alunos[$numero] = [
                'numero_pauta' => $numero,
                'nome' => $nome,
                'linha_origem' => $linha,
            ];
        }

        if ($alunos === []) {
            throw new RuntimeException(
                'A folha L.POR não contém alunos válidos para servir de referência.'
            );
        }

        return $alunos;
    }

    /**
     * Lê cada folha individual e indexa os registos pelo número de pauta.
     *
     * @param array<string, array<string, mixed>> $alunosReferencia
     * @param list<array<string, mixed>> $anomalias
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function lerDisciplinas(
        object $workbook,
        array $alunosReferencia,
        array &$anomalias
    ): array {
        $resultado = [];

        foreach (self::DISCIPLINAS as $chave => $configuracao) {
            $nomeFolha = $configuracao['folha'];
            $folha = $workbook->getSheetByName($nomeFolha);

            if (! $folha instanceof Worksheet) {
                throw new RuntimeException(
                    "A folha da disciplina {$nomeFolha} não foi encontrada."
                );
            }

            $colunaNumero = $nomeFolha === 'BD' ? 'B' : 'A';
            $colunaNome = $nomeFolha === 'BD' ? 'C' : 'B';

            $registos = [];

            for (
                $linha = self::LINHA_INICIAL_ALUNOS;
                $linha <= $folha->getHighestDataRow();
                $linha++
            ) {
                $numero = $this->normalizarNumero(
                    $this->valorCalculado(
                        $folha,
                        "{$colunaNumero}{$linha}"
                    )
                );

                $nomeLido = $this->texto(
                    $this->valorCalculado(
                        $folha,
                        "{$colunaNome}{$linha}"
                    )
                );

                if ($numero === null && $nomeLido === null) {
                    continue;
                }

                if ($numero === null) {
                    // Linhas de assinatura ou observações.
                    continue;
                }

                if (! isset($alunosReferencia[$numero])) {
                    $anomalias[] = [
                        'tipo' => 'ALUNO_NAO_EXISTE_NA_REFERENCIA',
                        'folha' => $nomeFolha,
                        'linha_origem' => $linha,
                        'numero_pauta' => $numero,
                        'aluno_nome_lido' => $nomeLido,
                    ];

                    continue;
                }

                if (isset($registos[$numero])) {
                    $anomalias[] = [
                        'tipo' => 'NUMERO_PAUTA_REPETIDO_NA_DISCIPLINA',
                        'folha' => $nomeFolha,
                        'linha_origem' => $linha,
                        'numero_pauta' => $numero,
                        'primeira_linha' => $registos[$numero]['linha_origem'],
                    ];

                    continue;
                }

                $alunoReferencia = $alunosReferencia[$numero];

                if (
                    $nomeLido !== null
                    && $this->normalizarNome($nomeLido)
                        !== $this->normalizarNome($alunoReferencia['nome'])
                ) {
                    $anomalias[] = [
                        'tipo' => 'NOME_DIVERGENTE_NA_DISCIPLINA',
                        'folha' => $nomeFolha,
                        'linha_origem' => $linha,
                        'numero_pauta' => $numero,
                        'nome_referencia' => $alunoReferencia['nome'],
                        'nome_lido' => $nomeLido,
                        'formula_nome' => $this->formula(
                            $folha,
                            "{$colunaNome}{$linha}"
                        ),
                        'acao' => 'Foi mantido o nome canónico de L.POR.',
                    ];
                }

                $campos = [];

                foreach (self::COLUNAS_NOTAS as $campo => $coluna) {
                    $campos[$campo] = $this->lerCampo(
                        $folha,
                        $coluna,
                        $linha
                    );
                }

                $registos[$numero] = [
                    'linha_origem' => $linha,
                    'numero_pauta' => $numero,
                    'aluno_nome_lido' => $nomeLido,
                    'campos' => $campos,
                ];
            }

            foreach ($alunosReferencia as $numero => $aluno) {
                if (! isset($registos[$numero])) {
                    $anomalias[] = [
                        'tipo' => 'ALUNO_AUSENTE_NA_DISCIPLINA',
                        'folha' => $nomeFolha,
                        'numero_pauta' => $numero,
                        'aluno_nome' => $aluno['nome'],
                    ];
                }
            }

            $resultado[$chave] = $registos;
        }

        return $resultado;
    }

    /**
     * Lê a folha FINAL e combina os resultados globais com as folhas individuais.
     *
     * @param array<string, array<string, mixed>> $alunosReferencia
     * @param array<string, array<string, array<string, mixed>>> $dadosDisciplinas
     * @param list<array<string, mixed>> $anomalias
     * @param list<array<string, mixed>> $observacoes
     * @return array<string, mixed>
     */
    private function lerFolhaFinal(
        Worksheet $folha,
        array $alunosReferencia,
        array $dadosDisciplinas,
        array &$anomalias,
        array &$observacoes
    ): array {
        $ano = $this->extrairIdentificacao(
            $this->valorCalculado($folha, 'AT12'),
            'Ano'
        );

        $sala = $this->extrairIdentificacao(
            $this->valorCalculado($folha, 'AT13'),
            'Sala'
        );

        $classe = $this->texto(
            $this->valorCalculado($folha, 'C12')
        );

        $curso = $this->extrairIdentificacao(
            $this->valorCalculado($folha, 'F13'),
            'CURSO'
        );

        $this->validarCabecalho($folha, $anomalias);

        $alunos = [];
        $numerosEncontrados = [];
        $ultimaLinha = $folha->getHighestDataRow();

        for ($linha = 17; $linha <= $ultimaLinha; $linha++) {
            $numeroOriginal = $this->valorCalculado(
                $folha,
                "B{$linha}"
            );

            $nomeOriginal = $this->texto(
                $this->valorCalculado($folha, "C{$linha}")
            );

            $numeroTexto = $this->texto($numeroOriginal);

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

            $numero = $this->normalizarNumero($numeroOriginal);

            if ($numero === null && $nomeOriginal === null) {
                continue;
            }

            if ($numero === null) {
                $anomalias[] = [
                    'tipo' => 'IDENTIFICACAO_INCOMPLETA',
                    'linha_origem' => $linha,
                    'numero_pauta' => $numeroTexto,
                    'aluno_nome_lido' => $nomeOriginal,
                ];

                continue;
            }

            if (! isset($alunosReferencia[$numero])) {
                $anomalias[] = [
                    'tipo' => 'ALUNO_FINAL_NAO_EXISTE_NA_REFERENCIA',
                    'linha_origem' => $linha,
                    'numero_pauta' => $numero,
                    'aluno_nome_lido' => $nomeOriginal,
                ];

                continue;
            }

            if (isset($numerosEncontrados[$numero])) {
                $anomalias[] = [
                    'tipo' => 'NUMERO_PAUTA_REPETIDO_NA_FINAL',
                    'numero_pauta' => $numero,
                    'linhas_origem' => [
                        $numerosEncontrados[$numero],
                        $linha,
                    ],
                ];

                continue;
            }

            $numerosEncontrados[$numero] = $linha;

            $alunoReferencia = $alunosReferencia[$numero];

            if (
                $nomeOriginal !== null
                && $this->normalizarNome($nomeOriginal)
                    !== $this->normalizarNome($alunoReferencia['nome'])
            ) {
                $anomalias[] = [
                    'tipo' => 'NOME_DIVERGENTE_NA_FINAL',
                    'linha_origem' => $linha,
                    'numero_pauta' => $numero,
                    'nome_referencia' => $alunoReferencia['nome'],
                    'nome_lido' => $nomeOriginal,
                ];
            }

            $disciplinasAluno = [];

            foreach (self::DISCIPLINAS as $chave => $configuracao) {
                $registo = $dadosDisciplinas[$chave][$numero] ?? null;

                if ($registo === null) {
                    $disciplinasAluno[$chave] = $this->camposDisciplinaVazios(
                        $configuracao['nome']
                    );

                    continue;
                }

                $disciplinasAluno[$chave] = array_merge(
                    [
                        'nome' => $configuracao['nome'],
                    ],
                    $registo['campos'],
                    [
                        // Compatibilidade com o serviço de importação actual.
                        'faltas_injustificadas' => $registo['campos']['fi_anual'],
                        'linha_origem' => $registo['linha_origem'],
                    ]
                );

                $this->detectarEstadoEEF(
                    $disciplinasAluno[$chave],
                    $linha,
                    $numero,
                    $configuracao['nome'],
                    $anomalias
                );
            }

            $formulaNome = $this->formula($folha, "C{$linha}");

            if ($formulaNome !== null) {
                $this->validarFormulaNome(
                    $formulaNome,
                    $linha,
                    $anomalias
                );
            }

            $alunos[] = [
                'linha_origem' => $linha,
                'numero_pauta' => $numero,
                'numero_pauta_formula' => $this->formula(
                    $folha,
                    "B{$linha}"
                ),
                // O nome da folha L.POR é a referência canónica.
                'aluno_nome_lido' => $alunoReferencia['nome'],
                'aluno_nome_formula' => $formulaNome,
                'disciplinas' => $disciplinasAluno,
                'resultado_final' => $this->lerCampo(
                    $folha,
                    'AT',
                    $linha
                ),
                'quadro_honra' => $this->lerCampo(
                    $folha,
                    'AV',
                    $linha
                ),
            ];
        }

        foreach ($alunosReferencia as $numero => $aluno) {
            if (! isset($numerosEncontrados[$numero])) {
                $anomalias[] = [
                    'tipo' => 'ALUNO_AUSENTE_NA_FINAL',
                    'numero_pauta' => $numero,
                    'aluno_nome' => $aluno['nome'],
                ];
            }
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
     * @return array<string, array{valor: int|float|string|null, formula: ?string}>
     */
    private function camposDisciplinaVazios(string $nome): array
    {
        $campos = ['nome' => $nome];

        foreach (self::COLUNAS_NOTAS as $campo => $_coluna) {
            $campos[$campo] = [
                'valor' => null,
                'formula' => null,
            ];
        }

        $campos['faltas_injustificadas'] = [
            'valor' => null,
            'formula' => null,
        ];

        return $campos;
    }

    /**
     * @param array<string, mixed> $disciplina
     * @param list<array<string, mixed>> $anomalias
     */
    private function detectarEstadoEEF(
        array $disciplina,
        int $linha,
        string $numero,
        string $nomeDisciplina,
        array &$anomalias
    ): void {
        foreach (['mt1', 'mt2', 'mt3', 'mfd'] as $campo) {
            $valor = $disciplina[$campo]['valor'] ?? null;

            if (
                is_string($valor)
                && mb_strtoupper(trim($valor)) === 'EEF'
            ) {
                $anomalias[] = [
                    'tipo' => 'EEF_COMO_ESTADO',
                    'linha_origem' => $linha,
                    'numero_pauta' => $numero,
                    'disciplina' => $nomeDisciplina,
                    'campo' => $campo,
                ];
            }
        }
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
                'folha' => $configuracao['folha'],
                'colunas' => self::COLUNAS_NOTAS,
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

    private function normalizarNumero(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (! is_numeric($valor)) {
            return null;
        }

        $numero = (float) $valor;

        if ($numero <= 0 || floor($numero) !== $numero) {
            return null;
        }

        return (string) (int) $numero;
    }

    private function normalizarNome(string $nome): string
    {
        $nome = mb_strtoupper(trim($nome), 'UTF-8');

        return preg_replace('/\s+/u', ' ', $nome) ?? $nome;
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
        $texto = mb_strtoupper(trim((string) $valor), 'UTF-8');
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

        for (
            $linha = 17;
            $linha <= min(64, $folha->getHighestDataRow());
            $linha++
        ) {
            foreach ([$colunaInicial, $colunaFinal] as $coluna) {
                $valor = $this->valorCalculado(
                    $folha,
                    "{$coluna}{$linha}"
                );

                if ($valor !== null && $this->texto($valor) !== null) {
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
