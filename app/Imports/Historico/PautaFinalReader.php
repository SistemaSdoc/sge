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
            $deteccao = $this->detectarFolhaFinal($workbook);
            $final = $deteccao['folha'];
            $classificacaoFolha = $deteccao['classificacao'];

            $referencia = $this->resolverFolhaReferencia(
                $workbook,
                $final
            );

            $colunasReferencia = $this->identificarColunasIdentificacao(
                $referencia
            );

            $anomalias = [];
            $observacoes = [];

            $alunosReferencia = $this->lerAlunosReferencia(
                $referencia,
                $colunasReferencia,
                $anomalias
            );

            $dadosDisciplinas = $this->lerDisciplinas(
                $workbook,
                $alunosReferencia,
                $anomalias
            );

            return $this->lerFolhaFinal(
                $final,
                $classificacaoFolha,
                $referencia,
                $colunasReferencia,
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
     * Detecta a folha de consolidação através da estrutura e das fórmulas.
     *
     * Uma candidata válida deve:
     * - possuir colunas de identificação de alunos;
     * - apresentar uma fórmula no primeiro nome;
     * - referenciar outra folha existente no mesmo livro;
     * - passar a validação da referência já implementada.
     *
     * Não utiliza o nome da folha como critério.
     */
    /**
     * @return array{folha: Worksheet, classificacao: string}
     */
    private function detectarFolhaFinal(object $workbook): array
    {
        $candidatasDetalhadas = [];
        $candidatasGerais = [];

        foreach ($workbook->getAllSheets() as $folha) {
            try {
                $analise = $this->analisarEstruturaFolha($folha);
            } catch (Throwable) {
                continue;
            }

            if ($analise['classificacao'] === 'CONSOLIDACAO_ANUAL_DETALHADA') {
                $candidatasDetalhadas[] = [
                    'folha' => $folha,
                    'classificacao' => $analise['classificacao'],
                ];
                continue;
            }

            if ($analise['classificacao'] === 'CONSOLIDACAO_ANUAL_GERAL') {
                $candidatasGerais[] = [
                    'folha' => $folha,
                    'classificacao' => $analise['classificacao'],
                ];
            }
        }

        if (count($candidatasDetalhadas) === 1) {
            return $candidatasDetalhadas[0];
        }

        if (count($candidatasDetalhadas) > 1) {
            $nomes = array_map(
                static fn (array $candidata): string =>
                    $candidata['folha']->getTitle(),
                $candidatasDetalhadas
            );

            throw new RuntimeException(
                'Foram encontradas várias consolidações anuais detalhadas: '
                .implode(', ', $nomes)
                .'. É necessário resolver a ambiguidade através do contexto documental.'
            );
        }

        if ($candidatasGerais !== []) {
            $nomes = array_map(
                static fn (array $candidata): string =>
                    $candidata['folha']->getTitle(),
                $candidatasGerais
            );

            throw new RuntimeException(
                'Foi identificada uma consolidação anual no modelo geral ('
                .implode(', ', $nomes)
                .'), mas este modelo ainda não é suportado pelo leitor de notas actual.'
            );
        }

        throw new RuntimeException(
            'Não foi possível identificar automaticamente uma folha de consolidação válida. '
            .'Nenhuma folha apresentou a estrutura anual detalhada exigida pelo leitor.'
        );
    }

    /**
     * Descobre a folha de referência através da fórmula do primeiro nome
     * na FINAL. Não exige um nome fixo para a folha.
     */

    /**
     * Analisa estruturalmente uma folha sem assumir o seu nome ou posição.
     *
     * A classificação é baseada na estrutura documental, nos cabeçalhos,
     * na temporalidade, nas fórmulas e nas referências entre folhas.
     *
     * @return array<string, mixed>
     */
    private function analisarEstruturaFolha(Worksheet $folha): array
    {
        $identificacao = [];

        try {
            $identificacao = $this->identificarColunasIdentificacao($folha);
        } catch (Throwable) {
            // A ausência de identificação é uma evidência, não uma falha
            // que impeça a análise documental da folha.
        }

        $avaliacoes = [];
        $contagemAvaliacoes = [];
        $periodos = [];
        $referencias = [];
        $disciplinasDeclaradas = [];
        $linhasCabecalho = [];
        $quantidadeFormulas = 0;
        $resultadoFinal = false;
        $mediaGlobal = false;
        $temDisciplinaDeclarada = false;
        $formulaNome = null;

        if ($identificacao !== []) {
            $formulaNome = $this->formula(
                $folha,
                $identificacao['nome'].$identificacao['linha_inicial']
            );
        }

        $camposReconhecidos = [
            'MT1', 'MT2', 'MT3',
            'MFD', 'CFD',
            'T1', 'T2', 'T3',
            'CF', 'PG', 'CA',
            'MAC', 'MAC1', 'MAC2', 'MAC3',
            'NPP', 'NPP1', 'NPP2', 'NPP3',
            'NPT', 'NPT1', 'NPT2', 'NPT3',
            'FI', 'FI1', 'FI2', 'FI3',
        ];

        foreach ($folha->getRowIterator() as $linha) {
            $numeroLinha = $linha->getRowIndex();
            $celulas = $linha->getCellIterator();
            $celulas->setIterateOnlyExistingCells(true);

            foreach ($celulas as $celula) {
                $valorOriginal = $celula->getValue();
                $coordenada = $celula->getCoordinate();

                if (
                    is_string($valorOriginal)
                    && str_starts_with($valorOriginal, '=')
                ) {
                    $quantidadeFormulas++;

                    preg_match_all(
                        '/(?:\'((?:[^\']|\'\')+)\'|([A-Z0-9_. -]+))!\$?[A-Z]{1,3}\$?\d+/iu',
                        $valorOriginal,
                        $correspondencias,
                        PREG_SET_ORDER
                    );

                    foreach ($correspondencias as $correspondencia) {
                        $nomeReferenciado = $correspondencia[1] !== ''
                            ? str_replace("''", "'", $correspondencia[1])
                            : trim($correspondencia[2]);

                        if ($nomeReferenciado !== '') {
                            $referencias[$nomeReferenciado] = true;
                        }
                    }
                }

                if (! is_string($valorOriginal)) {
                    continue;
                }

                $valor = trim($valorOriginal);

                if ($valor === '' || str_starts_with($valor, '=')) {
                    continue;
                }

                if (
                    preg_match('/DISCIPLINA\s*:\s*(.+)$/iu', $valor, $matches) === 1
                ) {
                    $temDisciplinaDeclarada = true;
                    $nomeDisciplina = trim($matches[1]);

                    if ($nomeDisciplina !== '') {
                        $disciplinasDeclaradas[
                            $this->gerarChaveDisciplina($nomeDisciplina)
                        ] = $nomeDisciplina;
                    }
                }

                $rotulo = $this->normalizarRotulo($valor);

                if (in_array($rotulo, $camposReconhecidos, true)) {
                    $avaliacoes[$rotulo] = true;
                    $contagemAvaliacoes[$rotulo] =
                        ($contagemAvaliacoes[$rotulo] ?? 0) + 1;
                    $linhasCabecalho[$numeroLinha] = true;
                }

                if (preg_match('/^MT([123])$/', $rotulo, $matches) === 1) {
                    $periodos[(int) $matches[1]] = true;
                }

                if (preg_match('/^T([123])$/', $rotulo, $matches) === 1) {
                    $periodos[(int) $matches[1]] = true;
                }

                if (in_array(
                    $rotulo,
                    ['RESULTADO', 'RESUL', 'RESULTADOFINAL'],
                    true
                )) {
                    $resultadoFinal = true;
                }

                if (in_array(
                    $rotulo,
                    [
                        'MEDIAGLOBAL',
                        'MEDIAGERAL',
                        'MEDIAFINAL',
                        'MEDIAANUAL',
                    ],
                    true
                )) {
                    $mediaGlobal = true;
                }
            }
        }

        $avaliacoesEncontradas = array_keys($avaliacoes);
        sort($avaliacoesEncontradas);

        $periodosEncontrados = array_keys($periodos);
        sort($periodosEncontrados);

        $referenciasEncontradas = array_keys($referencias);
        sort($referenciasEncontradas);

        $camposModeloGeral = ['T1', 'T2', 'CF', 'PG', 'CA'];

        $modeloGeral = count(array_filter(
            $camposModeloGeral,
            static fn (string $campo): bool =>
                ($contagemAvaliacoes[$campo] ?? 0) >= 3
        )) === count($camposModeloGeral);

        $modeloDetalhado =
            ($contagemAvaliacoes['MT1'] ?? 0) >= 3
            && ($contagemAvaliacoes['MT2'] ?? 0) >= 3
            && ($contagemAvaliacoes['MT3'] ?? 0) >= 3
            && (
                ($contagemAvaliacoes['MFD'] ?? 0) >= 3
                || ($contagemAvaliacoes['CFD'] ?? 0) >= 3
            );

        $temIdentificacao = $identificacao !== [];
        $temReferencias = $referenciasEncontradas !== [];
        $temFormulaNome = $formulaNome !== null;

        $classificacao = 'INDETERMINADA';
        $evidencias = [];

        if ($temIdentificacao) {
            $evidencias[] = 'IDENTIFICACAO_DE_ALUNOS';
        }

        if ($temFormulaNome) {
            $evidencias[] = 'NOME_DO_ALUNO_COM_FORMULA';
        }

        if ($temReferencias) {
            $evidencias[] = 'REFERENCIAS_A_OUTRAS_FOLHAS';
        }

        if ($quantidadeFormulas > 0) {
            $evidencias[] = 'FORMULAS_PRESENTES';
        }

        if ($modeloDetalhado) {
            $evidencias[] = 'MODELO_MT1_MT2_MT3_MFD_OU_CFD';
        }

        if ($modeloGeral) {
            $evidencias[] = 'MODELO_T1_T2_CF_PG_CA';
        }

        if ($resultadoFinal) {
            $evidencias[] = 'CAMPO_RESULTADO_FINAL';
        }

        if ($mediaGlobal) {
            $evidencias[] = 'CAMPO_MEDIA_GLOBAL';
        }

        if (count($periodosEncontrados) > 0) {
            $evidencias[] = 'PERIODOS_DE_AVALIACAO_IDENTIFICADOS';
        }

        if ($temIdentificacao && $temDisciplinaDeclarada) {
            $classificacao = 'FOLHA_INDIVIDUAL';
            $evidencias[] = 'DISCIPLINA_DECLARADA';
        } elseif ($modeloDetalhado && $temIdentificacao) {
            $classificacao = 'CONSOLIDACAO_ANUAL_DETALHADA';
        } elseif ($modeloGeral && $temIdentificacao) {
            $classificacao = 'CONSOLIDACAO_ANUAL_GERAL';
        } elseif (
            count($periodosEncontrados) === 1
            && $temIdentificacao
            && $temReferencias
        ) {
            $classificacao = 'CONSOLIDACAO_TRIMESTRAL';
            $evidencias[] = 'UM_UNICO_PERIODO_COM_REFERENCIAS_EXTERNAS';
        } elseif ($temIdentificacao && ! $temFormulaNome) {
            $classificacao = 'FOLHA_ORIGEM';
            $evidencias[] = 'NOME_DO_ALUNO_LITERAL';
        }

        if ($resultadoFinal && $mediaGlobal) {
            $evidencias[] = 'RESULTADO_E_MEDIA_GLOBAL_PRESENTES';
        }

        return [
            'folha' => $folha->getTitle(),
            'identificacao' => $identificacao,
            'disciplinas' => array_values($disciplinasDeclaradas),
            'quantidade_disciplinas_declaradas' => count($disciplinasDeclaradas),
            'avaliacoes' => $avaliacoesEncontradas,
            'temporalidade' => [
                'periodos' => $periodosEncontrados,
                'quantidade_periodos' => count($periodosEncontrados),
            ],
            'consolidacao' => [
                'modelo_detalhado' => $modeloDetalhado,
                'modelo_geral' => $modeloGeral,
                'tem_referencias_externas' => $temReferencias,
            ],
            'formulas' => [
                'quantidade' => $quantidadeFormulas,
                'formula_nome_aluno' => $formulaNome,
            ],
            'referencias_folhas' => $referenciasEncontradas,
            'resultado_final' => $resultadoFinal,
            'media_global' => $mediaGlobal,
            'classificacao' => $classificacao,
            'evidencias' => array_values(array_unique($evidencias)),
        ];
    }

    private function resolverFolhaReferencia(
        object $workbook,
        Worksheet $final
    ): Worksheet {
        $colunasFinal = $this->identificarColunasIdentificacao($final);

        $celulaNome = $colunasFinal['nome'].$colunasFinal['linha_inicial'];
        $formula = $this->formula($final, $celulaNome);

        if ($formula === null) {
            throw new RuntimeException(
                "A célula {$celulaNome} da FINAL não contém uma fórmula de referência para o aluno."
            );
        }

        $referencia = $this->interpretarFormulaReferencia($formula);

        if ($referencia === null) {
            throw new RuntimeException(
                "A fórmula de referência em {$celulaNome} não é reconhecida: {$formula}"
            );
        }

        $folha = $workbook->getSheetByName($referencia['folha']);

        if (! $folha instanceof Worksheet) {
            throw new RuntimeException(
                "A folha de referência {$referencia['folha']} indicada pela fórmula em {$celulaNome} não foi encontrada."
            );
        }

        $colunasReferencia = $this->identificarColunasIdentificacao($folha);

        if ($referencia['coluna'] !== $colunasReferencia['nome']) {
            throw new RuntimeException(
                "A fórmula em {$celulaNome} aponta para {$referencia['folha']}!{$referencia['coluna']}, mas a coluna de nome identificada é {$colunasReferencia['nome']}."
            );
        }

        if ($referencia['linha'] !== $colunasReferencia['linha_inicial']) {
            throw new RuntimeException(
                "A fórmula em {$celulaNome} aponta para a linha {$referencia['linha']} da folha {$referencia['folha']}, mas o primeiro aluno identificado está na linha {$colunasReferencia['linha_inicial']}."
            );
        }

        return $folha;
    }

    /**
     * Interpreta uma referência simples a uma célula de outra folha.
     *
     * @return array{folha: string, coluna: string, linha: int}|null
     */
    private function interpretarFormulaReferencia(string $formula): ?array
    {
        if (
            preg_match(
                '/^=\s*(?:\'((?:[^\']|\'\')+)\'|([^!]+))!\$?([A-Z]{1,3})\$?(\d+)$/iu',
                trim($formula),
                $matches
            ) !== 1
        ) {
            return null;
        }

        $nomeFolha = $matches[1] !== ''
            ? str_replace("''", "'", $matches[1])
            : trim($matches[2]);

        return [
            'folha' => $nomeFolha,
            'coluna' => mb_strtoupper($matches[3]),
            'linha' => (int) $matches[4],
        ];
    }

    /**
     * Identifica as colunas de número e nome pelos cabeçalhos da linha 9.
     *
     * @return array{numero: string, nome: string}
     */
    private function identificarColunasIdentificacao(
        Worksheet $folha
    ): array {
        $ultimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $folha->getHighestDataColumn()
        );

        $ultimaLinha = min(max(40, $folha->getHighestDataRow()), 60);
        $candidatos = [];

        for ($linhaCabecalho = 1; $linhaCabecalho <= $ultimaLinha; $linhaCabecalho++) {
            $colunasNumero = [];
            $colunasNome = [];

            for ($indice = 1; $indice <= $ultimaColuna; $indice++) {
                $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indice);
                $rotulo = $this->normalizarRotulo(
                    $this->valorCalculado($folha, "{$coluna}{$linhaCabecalho}")
                );

                if (in_array($rotulo, ['N', 'NUMERO'], true)) {
                    $colunasNumero[] = $indice;
                }

                if (in_array($rotulo, ['NOME', 'NOMEDOALUNO'], true)) {
                    $colunasNome[] = $indice;
                }
            }

            foreach ($colunasNome as $indiceNome) {
                foreach ($colunasNumero as $indiceNumero) {
                    if ($indiceNumero >= $indiceNome) {
                        continue;
                    }

                    $colunaNumero = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indiceNumero);
                    $colunaNome = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($indiceNome);

                    for (
                        $linhaDados = $linhaCabecalho + 1;
                        $linhaDados <= min($linhaCabecalho + 10, $folha->getHighestDataRow());
                        $linhaDados++
                    ) {
                        $numero = $this->normalizarNumero(
                            $this->valorCalculado($folha, "{$colunaNumero}{$linhaDados}")
                        );
                        $nome = $this->texto(
                            $this->valorCalculado($folha, "{$colunaNome}{$linhaDados}")
                        );
                        $formulaNome = $this->formula($folha, "{$colunaNome}{$linhaDados}");

                        if ($numero === null || ($nome === null && $formulaNome === null)) {
                            continue;
                        }

                        $candidatos[] = [
                            'numero' => $colunaNumero,
                            'nome' => $colunaNome,
                            'linha_cabecalho' => $linhaCabecalho,
                            'linha_inicial' => $linhaDados,
                            'distancia' => $indiceNome - $indiceNumero,
                            'intervalo' => $linhaDados - $linhaCabecalho,
                        ];

                        break;
                    }
                }
            }
        }

        if ($candidatos === []) {
            throw new RuntimeException(
                "A folha {$folha->getTitle()} não apresenta cabeçalhos Nº/NOME seguidos de um aluno identificável."
            );
        }

        usort($candidatos, static function (array $a, array $b): int {
            return ($a['intervalo'] <=> $b['intervalo'])
                ?: ($a['distancia'] <=> $b['distancia'])
                ?: ($a['linha_cabecalho'] <=> $b['linha_cabecalho']);
        });

        $melhor = $candidatos[0];

        if (
            isset($candidatos[1])
            && $candidatos[1]['intervalo'] === $melhor['intervalo']
            && $candidatos[1]['distancia'] === $melhor['distancia']
            && $candidatos[1]['linha_cabecalho'] === $melhor['linha_cabecalho']
            && $candidatos[1]['numero'] !== $melhor['numero']
        ) {
            throw new RuntimeException(
                "A folha {$folha->getTitle()} apresenta estruturas ambíguas de identificação."
            );
        }

        return [
            'numero' => $melhor['numero'],
            'nome' => $melhor['nome'],
            'linha_cabecalho' => $melhor['linha_cabecalho'],
            'linha_inicial' => $melhor['linha_inicial'],
        ];
    }

    /**
     * Constrói a lista canónica de alunos a partir da folha de referência.
     *
     * @param array{numero: string, nome: string} $colunas
     * @param list<array<string, mixed>> $anomalias
     * @return array<string, array<string, mixed>>
     */
    private function lerAlunosReferencia(
        Worksheet $folha,
        array $colunas,
        array &$anomalias
    ): array {
        $alunos = [];

        for (
            $linha = $colunas['linha_inicial'];
            $linha <= $folha->getHighestDataRow();
            $linha++
        ) {
            $numero = $this->normalizarNumero(
                $this->valorCalculado(
                    $folha,
                    $colunas['numero'].$linha
                )
            );

            $nome = $this->texto(
                $this->valorCalculado(
                    $folha,
                    $colunas['nome'].$linha
                )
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
                'A folha de referência não contém alunos válidos.'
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

        foreach ($workbook->getWorksheetIterator() as $folha) {
            $nomeFolha = $folha->getTitle();

            if (in_array(
                $this->normalizarRotulo($nomeFolha),
                ['FINAL', 'ITRI', 'IITRI'],
                true
            )) {
                continue;
            }

            $identificacao = $this->identificarDisciplina($folha);

            if ($identificacao === null) {
                continue;
            }

            $colunasIdentificacao = $this->identificarColunasIdentificacao($folha);
            $colunasAvaliacoes = $this->identificarColunasAvaliacoes($folha);
            $linhaCabecalhoDocumental = $this->identificarLinhaCabecalhoDocumental(
                $folha,
                $colunasIdentificacao
            );

            $chave = $this->gerarChaveDisciplina($identificacao);

            if (isset($resultado[$chave])) {
                throw new RuntimeException(
                    "Foram encontradas duas folhas com a mesma disciplina: {$identificacao}."
                );
            }

            $registos = [];

            for (
                $linha = $colunasIdentificacao['linha_inicial'];
                $linha <= $folha->getHighestDataRow();
                $linha++
            ) {
                $numero = $this->normalizarNumero(
                    $this->valorCalculado(
                        $folha,
                        $colunasIdentificacao['numero'].$linha
                    )
                );

                $nomeLido = $this->texto(
                    $this->valorCalculado(
                        $folha,
                        $colunasIdentificacao['nome'].$linha
                    )
                );

                if ($numero === null && $nomeLido === null) {
                    continue;
                }

                if ($numero === null) {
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
                            $colunasIdentificacao['nome'].$linha
                        ),
                        'acao' => 'Foi mantido o nome canónico da folha de referência.',
                    ];
                }

                $campos = [];

                foreach ($colunasAvaliacoes as $campo => $coluna) {
                    $campos[$campo] = $this->lerCampo(
                        $folha,
                        $coluna,
                        $linha
                    );
                }

                $avaliacoesDocumentais = $linhaCabecalhoDocumental === null
                    ? []
                    : $this->lerAvaliacoesDocumentais(
                        $folha,
                        $linhaCabecalhoDocumental,
                        $linha,
                        $colunasIdentificacao
                    );

                $registos[$numero] = [
                    'linha_origem' => $linha,
                    'numero_pauta' => $numero,
                    'aluno_nome_lido' => $nomeLido,
                    'campos' => $campos,
                    'avaliacoes_documentais' => $avaliacoesDocumentais,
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

            $resultado[$chave] = [
                'nome' => $identificacao,
                'folha' => $nomeFolha,
                'colunas' => $colunasAvaliacoes,
                'registos' => $registos,
            ];
        }

        if ($resultado === []) {
            throw new RuntimeException(
                'Não foram encontradas folhas individuais com identificação de disciplina.'
            );
        }

        return $resultado;
    }

    /**
     * Descobre a linha de cabeçalhos das avaliações sem depender dos seus nomes.
     *
     * A escolha considera a existência de valores nas respectivas colunas
     * em linhas que contenham números de pauta válidos.
     *
     * @param array<string, mixed> $colunasIdentificacao
     */
    private function identificarLinhaCabecalhoDocumental(
        Worksheet $folha,
        array $colunasIdentificacao
    ): ?int {
        $ultimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $folha->getHighestDataColumn()
        );

        $colunaNumero = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $colunasIdentificacao['numero']
        );

        $colunaNome = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $colunasIdentificacao['nome']
        );

        $primeiraColunaAvaliacoes = max($colunaNumero, $colunaNome) + 1;
        $linhaInicialAlunos = $colunasIdentificacao['linha_inicial'];
        $ultimaLinha = $folha->getHighestDataRow();

        $melhorLinha = null;
        $maiorPontuacao = 0;

        for ($linha = 1; $linha < $linhaInicialAlunos; $linha++) {
            $pontuacao = 0;

            for (
                $indice = $primeiraColunaAvaliacoes;
                $indice <= $ultimaColuna;
                $indice++
            ) {
                $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                    $indice
                );

                $rotulo = $this->texto(
                    $this->valorCalculado($folha, "{$coluna}{$linha}")
                );

                if ($rotulo === null) {
                    continue;
                }

                for (
                    $linhaDados = $linhaInicialAlunos;
                    $linhaDados <= $ultimaLinha;
                    $linhaDados++
                ) {
                    $numero = $this->normalizarNumero(
                        $this->valorCalculado(
                            $folha,
                            $colunasIdentificacao['numero'].$linhaDados
                        )
                    );

                    if (
                        $numero !== null
                        && $this->valorCalculado(
                            $folha,
                            $coluna.$linhaDados
                        ) !== null
                    ) {
                        $pontuacao++;
                        break;
                    }
                }
            }

            if ($pontuacao > $maiorPontuacao) {
                $maiorPontuacao = $pontuacao;
                $melhorLinha = $linha;
            } elseif (
                $pontuacao > 0
                && $pontuacao === $maiorPontuacao
                && $melhorLinha !== null
                && $linha > $melhorLinha
            ) {
                $melhorLinha = $linha;
            }
        }

        return $maiorPontuacao >= 2 ? $melhorLinha : null;
    }

    /**
     * Preserva os cabeçalhos e valores originais das avaliações.
     *
     * @param array<string, mixed> $colunasIdentificacao
     * @return list<array{
     *     rotulo: string,
     *     rotulo_normalizado: string,
     *     coluna: string,
     *     valor: int|float|string|null,
     *     formula: ?string
     * }>
     */
    private function lerAvaliacoesDocumentais(
        Worksheet $folha,
        int $linhaCabecalho,
        int $linhaAluno,
        array $colunasIdentificacao
    ): array {
        $ultimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $folha->getHighestDataColumn()
        );

        $colunaNumero = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $colunasIdentificacao['numero']
        );

        $colunaNome = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $colunasIdentificacao['nome']
        );

        $primeiraColunaAvaliacoes = max($colunaNumero, $colunaNome) + 1;
        $avaliacoes = [];

        for (
            $indice = $primeiraColunaAvaliacoes;
            $indice <= $ultimaColuna;
            $indice++
        ) {
            $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                $indice
            );

            $rotulo = $this->texto(
                $this->valorCalculado(
                    $folha,
                    "{$coluna}{$linhaCabecalho}"
                )
            );

            if ($rotulo === null) {
                continue;
            }

            $campo = $this->lerCampo($folha, $coluna, $linhaAluno);

            $avaliacoes[] = [
                'rotulo' => $rotulo,
                'rotulo_normalizado' => $this->normalizarRotulo($rotulo),
                'coluna' => $coluna,
                'valor' => $campo['valor'],
                'formula' => $campo['formula'],
            ];
        }

        return $avaliacoes;
    }

    private function identificarDisciplina(Worksheet $folha): ?string
    {
        $ultimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $folha->getHighestDataColumn()
        );

        $ultimaLinha = min(max(30, $folha->getHighestDataRow()), 50);

        for ($linha = 1; $linha <= $ultimaLinha; $linha++) {
            for ($indice = 1; $indice <= $ultimaColuna; $indice++) {
                $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                    $indice
                );

                $valor = $this->texto(
                    $this->valorCalculado($folha, "{$coluna}{$linha}")
                );

                if ($valor === null) {
                    continue;
                }

                if (
                    preg_match(
                        '/DISCIPLINA\s*:\s*(.+)$/iu',
                        $valor,
                        $matches
                    ) === 1
                ) {
                    $nome = trim($matches[1]);

                    return $nome !== '' ? $nome : null;
                }
            }
        }

        return null;
    }

    private function gerarChaveDisciplina(string $nome): string
    {
        $normalizado = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome);

        if ($normalizado === false) {
            $normalizado = $nome;
        }

        $chave = strtolower($normalizado);
        $chave = preg_replace('/[^a-z0-9]+/', '_', $chave) ?? '';
        $chave = trim($chave, '_');

        if ($chave === '') {
            throw new RuntimeException(
                "Não foi possível gerar uma chave para a disciplina: {$nome}."
            );
        }

        // Mantém a chave canónica exigida pelo serviço de importação.
        $equivalencias = [
            'lingua_portuguesa' => 'portugues',
            't_l_programacao' => 'tlp',
            't_i_c' => 'tic',
            'o_a_e' => 'oae',
            'f_a_i' => 'fai',
        ];

        return $equivalencias[$chave] ?? $chave;
    }

    /**
     * Descobre as colunas de avaliação pela posição do primeiro MAC.
     *
     * @return array<string, string>
     */
    /**
     * Identifica as colunas de avaliação pelos respectivos cabeçalhos.
     *
     * Os campos opcionais podem estar ausentes, sem deslocar os restantes.
     *
     * @return array<string, string>
     */
    private function identificarColunasAvaliacoes(Worksheet $folha): array
    {
        $ultimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $folha->getHighestDataColumn()
        );

        $colunasIdentificacao = $this->identificarColunasIdentificacao($folha);
        $linhaInicialAlunos = $colunasIdentificacao['linha_inicial'];

        // Descobre a linha com maior concentração de cabeçalhos de avaliação.
        $linhaCabecalho = null;
        $maiorPontuacao = 0;

        for ($linha = 1; $linha <= min(40, $folha->getHighestDataRow()); $linha++) {
            $pontuacao = 0;
            $temMT = false;

            for ($indice = 1; $indice <= $ultimaColuna; $indice++) {
                $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                    $indice
                );

                $rotuloLinha = $this->normalizarRotulo(
                    $this->valorCalculado($folha, "{$coluna}{$linha}")
                );

                if (preg_match('/^MT[123]?$/', $rotuloLinha) === 1) {
                    $pontuacao++;
                    $temMT = true;
                } elseif (
                    preg_match('/^(MAC|NPP|NPT|FI)[123]?$/', $rotuloLinha) === 1
                    || in_array($rotuloLinha, ['MFD', 'RESUL', 'RESULTADO'], true)
                ) {
                    $pontuacao++;
                }
            }

            if ($temMT && $pontuacao > $maiorPontuacao) {
                $maiorPontuacao = $pontuacao;
                $linhaCabecalho = $linha;
            }
        }

        if ($linhaCabecalho === null) {
            throw new RuntimeException(
                "A folha {$folha->getTitle()} não apresenta uma linha válida de cabeçalhos de avaliação."
            );
        }

        $destinos = [
            'MAC' => ['mac1', 'mac2', 'mac3'],
            'NPP' => ['npp1', 'npp2', 'npp3'],
            'NPT' => ['npt1', 'npt2', 'npt3'],
            'FI' => ['fi1', 'fi2', 'fi_anual'],
        ];

        $ocorrencias = array_fill_keys(
            array_keys($destinos),
            0
        );

        $colunas = [];
        $candidatasMT = [];

        $camposUnicos = [
            'MFD' => 'mfd',
            'RESUL' => 'resultado_disciplina',
            'RESULTADO' => 'resultado_disciplina',
        ];

        for ($indice = 1; $indice <= $ultimaColuna; $indice++) {
            $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                $indice
            );

            $rotulo = $this->normalizarRotulo(
                $this->valorCalculado($folha, "{$coluna}{$linhaCabecalho}")
            );

            if ($rotulo === '') {
                continue;
            }

            if (preg_match('/^MT([123])?$/', $rotulo, $matches) === 1) {
                $candidatasMT[] = [
                    'coluna' => $coluna,
                    'rotulo' => $rotulo,
                    'indice' => isset($matches[1])
                        ? (int) $matches[1]
                        : null,
                ];

                continue;
            }

            if (preg_match('/^(MAC|NPP|NPT|FI)([123])?$/', $rotulo, $matches) === 1) {
                $grupo = $matches[1];
                $sufixo = $matches[2] ?? '';

                $ocorrencia = $sufixo !== ''
                    ? (int) $sufixo - 1
                    : $ocorrencias[$grupo];

                $destino = $destinos[$grupo][$ocorrencia] ?? null;

                if ($destino === null) {
                    // Cabeçalho excedente: só é tolerado se não tiver
                    // conteúdo associado a um número de pauta.
                    $colunaNumero = $colunasIdentificacao['numero'];
                    $temDados = false;

                    for (
                        $linha = $linhaInicialAlunos;
                        $linha <= $folha->getHighestDataRow();
                        $linha++
                    ) {
                        $numero = $this->normalizarNumero(
                            $this->valorCalculado(
                                $folha,
                                $colunaNumero.$linha
                            )
                        );

                        if (
                            $numero !== null
                            && $this->valorCalculado($folha, $coluna.$linha) !== null
                        ) {
                            $temDados = true;
                            break;
                        }
                    }

                    if ($temDados) {
                        throw new RuntimeException(
                            "A folha {$folha->getTitle()} apresenta dados numa ocorrência excedente de {$grupo}, coluna {$coluna}."
                        );
                    }

                    continue;
                }

                $colunas[$destino] = $coluna;
                $ocorrencias[$grupo] = max(
                    $ocorrencias[$grupo],
                    $ocorrencia + 1
                );

                continue;
            }

            if (isset($camposUnicos[$rotulo])) {
                $destino = $camposUnicos[$rotulo];

                if (isset($colunas[$destino])) {
                    throw new RuntimeException(
                        "A folha {$folha->getTitle()} apresenta o cabeçalho {$rotulo} repetido."
                    );
                }

                $colunas[$destino] = $coluna;
            }
        }

        // Resolver MT1, MT2 e MT3 pelas fórmulas, não apenas pelos rótulos.
        $colunaNumero = $this->identificarColunasIdentificacao($folha)['numero'];
        $mapeamentoMT = [];

        foreach ($candidatasMT as $candidata) {
            $coluna = $candidata['coluna'];
            $periodo = null;

            for (
                $linha = $linhaInicialAlunos;
                $linha <= $folha->getHighestDataRow();
                $linha++
            ) {
                $numero = $this->normalizarNumero(
                    $this->valorCalculado($folha, $colunaNumero.$linha)
                );

                if ($numero === null) {
                    continue;
                }

                $formula = $this->formula($folha, $coluna.$linha);

                if (
                    $formula !== null
                    && preg_match(
                        '/SUM\(\s*([A-Z]+)\d+\s*:\s*([A-Z]+)\d+\s*\)/i',
                        $formula,
                        $formulaMatches
                    ) === 1
                ) {
                    $primeira = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
                        $formulaMatches[1]
                    );

                    $ultima = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
                        $formulaMatches[2]
                    );

                    $periodo = match (true) {
                        $primeira >= 4 && $ultima <= 6 => 1,
                        $primeira >= 9 && $ultima <= 11 => 2,
                        $primeira >= 14 && $ultima <= 16 => 3,
                        default => null,
                    };
                }

                if ($periodo !== null) {
                    break;
                }
            }

            $periodo ??= $candidata['indice'];

            if ($periodo === null) {
                continue;
            }

            if (isset($mapeamentoMT[$periodo])) {
                throw new RuntimeException(
                    "A folha {$folha->getTitle()} apresenta mais de uma coluna identificada como MT{$periodo}."
                );
            }

            $mapeamentoMT[$periodo] = $coluna;
        }

        foreach ([1, 2, 3] as $periodo) {
            if (isset($mapeamentoMT[$periodo])) {
                $colunas["mt{$periodo}"] = $mapeamentoMT[$periodo];
            }
        }

        // Folhas históricas podem utilizar modelos de avaliação diferentes.
        // Os campos não reconhecidos serão preservados documentalmente.
        return $colunas;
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
        string $classificacaoFolha,
        Worksheet $folhaReferencia,
        array $colunasReferencia,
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

        $colunasIdentificacao = $this->identificarColunasIdentificacao($folha);
        $linhaInicialAlunos = $colunasIdentificacao['linha_inicial'];

        $this->validarCabecalho($folha, $colunasIdentificacao, $anomalias);

        $blocosFinal = $this->descobrirBlocosDisciplinasFinal($folha, $dadosDisciplinas);

        foreach ($blocosFinal as $chave => $bloco) {
            $dadosDisciplinas[$chave]['bloco_final'] = $bloco;
        }

        $alunos = [];
        $numerosEncontrados = [];
        $ultimaLinha = $folha->getHighestDataRow();

        for ($linha = $linhaInicialAlunos; $linha <= $ultimaLinha; $linha++) {
            $numeroOriginal = $this->valorCalculado(
                $folha,
                $colunasIdentificacao['numero'] . $linha
            );

            $nomeOriginal = $this->texto(
                $this->valorCalculado(
                    $folha,
                    $colunasIdentificacao['nome'] . $linha
                )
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

            foreach ($dadosDisciplinas as $chave => $configuracao) {
                if (! isset($blocosFinal[$chave])) {
                    throw new RuntimeException("A disciplina {$configuracao['nome']} não tem bloco correspondente na FINAL.");
                }
            }

            foreach ($dadosDisciplinas as $chave => $configuracao) {
                $registo = $dadosDisciplinas[$chave]['registos'][$numero] ?? null;

                if ($registo === null) {
                    $camposFinal = $this->lerCamposBlocoFinal(
                        $folha,
                        $configuracao['bloco_final'],
                        $linha
                    );

                    $disciplinaVazia = $this->camposDisciplinaVazios(
                        $configuracao['nome'],
                        $configuracao['colunas'],
                        $camposFinal,
                        $configuracao['bloco_final']
                    );

                    foreach (['mt1', 'mt2', 'mt3', 'mfd'] as $campo) {
                        $disciplinaVazia[$campo] = $this->resolverCampoComFinal(
                            $disciplinaVazia[$campo] ?? [],
                            $camposFinal[$campo] ?? []
                        );
                    }

                    $disciplinasAluno[$chave] = $disciplinaVazia;

                    $this->detectarEstadoEEF(
                        $disciplinasAluno[$chave],
                        $linha,
                        $numero,
                        $configuracao['nome'],
                        $anomalias
                    );

                    continue;
                }

                $camposFinal = $this->lerCamposBlocoFinal(
                    $folha,
                    $configuracao['bloco_final'],
                    $linha
                );

                $disciplinasAluno[$chave] = array_merge(
                    [
                        'nome' => $configuracao['nome'],
                    ],
                    $registo['campos'],
                    [
                        // Compatibilidade com o serviço de importação actual.
                        'faltas_injustificadas' => $registo['campos']['fi_anual'] ?? null,
                        'linha_origem' => $registo['linha_origem'],
                        'bloco_final' => $configuracao['bloco_final'],
                        'campos_final' => $camposFinal,

                        // Preservação integral das avaliações da folha individual.
                        'avaliacoes_documentais' => $registo['avaliacoes_documentais'] ?? [],
                    ]
                );

                foreach (['mt1', 'mt2', 'mt3', 'mfd'] as $campo) {
                    $disciplinasAluno[$chave][$campo] =
                        $this->resolverCampoComFinal(
                            $registo['campos'][$campo] ?? [],
                            $camposFinal[$campo] ?? []
                        );
                }

                $this->detectarEstadoEEF(
                    $disciplinasAluno[$chave],
                    $linha,
                    $numero,
                    $configuracao['nome'],
                    $anomalias
                );
            }

            // Alias documental para manter compatibilidade com consumidores antigos.
            if (isset($disciplinasAluno['portugues'])) {
                $disciplinasAluno['lingua_portuguesa'] =
                    $disciplinasAluno['portugues'];
            }

            $formulaNome = $this->formula(
                $folha,
                $colunasIdentificacao['nome'] . $linha
            );

            if ($formulaNome !== null) {
                $this->validarFormulaNome(
                    $formulaNome,
                    $linha,
                    $folhaReferencia,
                    $colunasReferencia,
                    $colunasIdentificacao,
                    $anomalias
                );
            }

            $alunos[] = [
                'linha_origem' => $linha,
                'numero_pauta' => $numero,
                'numero_pauta_formula' => $this->formula(
                    $folha,
                    $colunasIdentificacao['numero'] . $linha
                ),
                // O nome da folha de referência é a identificação canónica.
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
            $linhaInicialAlunos,
            $anomalias
        );

        return [
            'folha_origem' => $folha->getTitle(),
            'classificacao_folha' => $classificacaoFolha,
            'ano_lectivo_lido' => $ano,
            'classe_lida' => $classe,
            'curso_lido' => $curso,
            'sala_lida' => $sala,
            'disciplinas' => $this->mapaDisciplinas($dadosDisciplinas),
            'alunos' => $alunos,
            'observacoes_documentais' => $observacoes,
            'anomalias' => $anomalias,
        ];
    }

    /**
     * @return array<string, array{valor: int|float|string|null, formula: ?string}>
     */
    /**
     * Descobre os blocos de disciplinas na FINAL através das mesclagens,
     * dos nomes da linha 14 e dos cabeçalhos da linha 16.
     *
     * @param array<string, array<string, mixed>> $dadosDisciplinas
     * @return array<string, array{nome: string, intervalo: string, colunas: array<string, string>}>
     */
    /**
     * Descobre os blocos através da sequência de cabeçalhos da linha 16.
     * Não depende da existência de células mescladas.
     *
     * @param array<string, array<string, mixed>> $dadosDisciplinas
     * @return array<string, array{nome: string, intervalo: string, colunas: array<string, string>}>
     */

private function descobrirBlocosDisciplinasFinal(
    Worksheet $folha,
    array $dadosDisciplinas
): array {
    $ultimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
        $folha->getHighestDataColumn()
    );

    $ultimaLinha = min(40, $folha->getHighestDataRow());
    $blocos = [];

    foreach ($dadosDisciplinas as $chave => $disciplina) {
        $dadosDisciplinas[$chave]['nome_normalizado'] =
            $this->normalizarRotulo($disciplina['nome']);
    }

    for ($linha = 1; $linha <= $ultimaLinha; $linha++) {
        for ($indice = 1; $indice <= $ultimaColuna - 3; $indice++) {
            $colunas = [];

            for ($deslocamento = 0; $deslocamento < 3; $deslocamento++) {
                $colunas[] =
                    \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                        $indice + $deslocamento
                    );
            }

            $cabecalhos = [];

            foreach ($colunas as $coluna) {
                $cabecalhos[] = $this->normalizarRotulo(
                    $this->valorCalculado(
                        $folha,
                        "{$coluna}{$linha}"
                    )
                );
            }

            if ($cabecalhos !== ['MT1', 'MT2', 'MT3']) {
                continue;
            }

            $indiceFinal = $indice + 3;

            $colunaFinal =
                \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                    $indiceFinal
                );

            // MFD e CFD podem estar na linha dos MT ou na linha superior.
            $tipoFinal = '';

            foreach ([$linha, $linha - 1] as $linhaFinal) {
                if ($linhaFinal < 1) {
                    continue;
                }

                $rotulo = $this->normalizarRotulo(
                    $this->valorCalculado(
                        $folha,
                        "{$colunaFinal}{$linhaFinal}"
                    )
                );

                if (in_array($rotulo, ['MFD', 'CFD'], true)) {
                    $tipoFinal = $rotulo;
                    break;
                }
            }

            if ($tipoFinal === '') {
                continue;
            }

            // Procura o título da disciplina nas células anteriores
            // ao bloco, sem depender de uma coluna fixa ou de mesclagens.
            $candidatos = [];

            $colunaMinima = max(1, $indice - 10);

            for (
                $linhaNome = max(1, $linha - 5);
                $linhaNome < $linha;
                $linhaNome++
            ) {
                for (
                    $indiceNome = $colunaMinima;
                    $indiceNome <= $indice;
                    $indiceNome++
                ) {
                    $colunaNome =
                        \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                            $indiceNome
                        );

                    $texto = $this->texto(
                        $this->valorCalculado(
                            $folha,
                            "{$colunaNome}{$linhaNome}"
                        )
                    );

                    if ($texto === null) {
                        continue;
                    }

                    $normalizado = $this->normalizarRotulo($texto);

                    if (in_array($normalizado, ['EN', 'FINJ', 'CFD', 'MFD'], true)) {
                        continue;
                    }

                    foreach ($dadosDisciplinas as $chave => $disciplina) {
                        if (! $this->nomesDisciplinaCorrespondem(
                            $disciplina['nome'],
                            $texto
                        )) {
                            continue;
                        }

                        // Um título não pode atravessar outro título de
                        // disciplina na mesma linha documental.
                      // Qualquer título documental intermédio impede que
// uma disciplina seja associada a um bloco posterior.
$tituloUltrapassado = false;

for (
    $indiceIntermedio = $indiceNome + 1;
    $indiceIntermedio <= $indice;
    $indiceIntermedio++
) {
    $colunaIntermedia =
        \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
            $indiceIntermedio
        );

    $textoIntermedio = $this->texto(
        $this->valorCalculado(
            $folha,
            "{$colunaIntermedia}{$linhaNome}"
        )
    );

    if ($textoIntermedio === null) {
        continue;
    }

    $normalizadoIntermedio = $this->normalizarRotulo(
        $textoIntermedio
    );

    if (in_array(
        $normalizadoIntermedio,
        ['EN', 'FINJ', 'CFD', 'MFD'],
        true
    )) {
        continue;
    }

    $tituloUltrapassado = true;
    break;
}

if ($tituloUltrapassado) {
    continue;
}

                        $candidatos[$chave] = [
                            'nome' => $texto,
                            'distancia' => $indice - $indiceNome,
                            'distancia_linha' => $linha - $linhaNome,
                        ];
                    }
                }
            }

            if ($candidatos === []) {
                continue;
            }

            // Selecciona o título espacialmente mais próximo.
            // Empates não são resolvidos arbitrariamente.
            uasort(
                $candidatos,
                static fn (array $a, array $b): int =>
                    [$a['distancia'], $a['distancia_linha']]
                    <=>
                    [$b['distancia'], $b['distancia_linha']]
            );

            $primeiro = reset($candidatos);
            $maisProximos = array_filter(
                $candidatos,
                static fn (array $candidato): bool =>
                    $candidato['distancia'] === $primeiro['distancia']
                    && $candidato['distancia_linha'] === $primeiro['distancia_linha']
            );

            if (count($maisProximos) !== 1) {
                throw new RuntimeException(
                    "O bloco {$colunas[0]}:{$colunaFinal} tem títulos de disciplina ambíguos."
                );
            }

            $chaveDisciplina = array_key_first($maisProximos);

            $colunasBloco = [
                'MT1' => $colunas[0],
                'MT2' => $colunas[1],
                'MT3' => $colunas[2],
                $tipoFinal => $colunaFinal,
            ];

            $blocos[] = [
                'chave' => $chaveDisciplina,
                'nome' => $maisProximos[$chaveDisciplina]['nome'],
                'tipo_final' => $tipoFinal,
                'intervalo' => "{$colunas[0]}:{$colunaFinal}",
                'colunas' => $colunasBloco,
            ];

            $indice += 2;
        }
    }

    $resultado = [];
    $blocosUtilizados = [];

    foreach ($dadosDisciplinas as $chave => $disciplina) {
        $correspondencias = [];

        foreach ($blocos as $indiceBloco => $bloco) {
            if ($bloco['chave'] === $chave) {
                $correspondencias[] = $indiceBloco;
            }
        }

        if (count($correspondencias) !== 1) {
            $descricao = count($correspondencias) === 0
                ? 'nenhum bloco'
                : 'mais de um bloco';

            throw new RuntimeException(
                "A disciplina {$disciplina['nome']} apresentou {$descricao} correspondente na pauta final."
            );
        }

        $indiceBloco = $correspondencias[0];

        if (isset($blocosUtilizados[$indiceBloco])) {
            throw new RuntimeException(
                "O bloco {$blocos[$indiceBloco]['intervalo']} foi associado a mais de uma disciplina."
            );
        }

        $blocosUtilizados[$indiceBloco] = true;
        $resultado[$chave] = $blocos[$indiceBloco];

        unset($resultado[$chave]['chave']);
    }

    return $resultado;
}


    private function nomesDisciplinaCorrespondem(
        string $nomeDisciplina,
        string $nomeBloco
    ): bool {
        $disciplina = $this->normalizarRotulo($nomeDisciplina);
        $bloco = $this->normalizarRotulo($nomeBloco);

        if ($disciplina === $bloco) {
            return true;
        }

        // Equivalências documentais explícitas entre folhas individuais
        // e os títulos abreviados da folha FINAL.
        $equivalenciasDocumentais = [
            'LINGUAPORTUGUESA' => ['LPORTUGUESA'],
            'INGLES' => ['LINGLESA'],
            'BD' => ['BDADOS'],
            'REDES' => ['REDESDECOMP'],
            'EDUCACAOFISICA' => ['EDFISICA'],
        ];

        if (in_array(
            $bloco,
            $equivalenciasDocumentais[$disciplina] ?? [],
            true
        )) {
            return true;
        }

        // Aceita abreviaturas documentais formadas pelas iniciais.
        $palavras = preg_split(
            '/\s+/u',
            mb_strtoupper(trim($nomeDisciplina), 'UTF-8')
        ) ?: [];

        $iniciais = '';

        foreach ($palavras as $palavra) {
            $palavra = $this->normalizarRotulo($palavra);

            if ($palavra !== '') {
                $iniciais .= mb_substr($palavra, 0, 1);
            }
        }

        if ($iniciais !== '' && $iniciais === $bloco) {
            return true;
        }

        // Ex.: L.PORTUGUESA corresponde a LINGUA PORTUGUESA.
        if (
            strlen($bloco) > 1
            && $bloco[0] === $disciplina[0]
            && substr($bloco, 1) === substr($disciplina, -strlen(substr($bloco, 1)))
        ) {
            return true;
        }

        return false;
    }
    private function camposDisciplinaVazios(
        string $nome,
        array $colunas,
        array $camposFinal,
        array $blocoFinal
    ): array {
        $campos = ['nome' => $nome];

        foreach ($colunas as $campo => $_coluna) {
            $campos[$campo] = [
                'valor' => null,
                'formula' => null,
            ];
        }

        $campos['faltas_injustificadas'] = [
            'valor' => null,
            'formula' => null,
        ];

        $campos['bloco_final'] = $blocoFinal;
        $campos['campos_final'] = $camposFinal;

        return $campos;
    }

    /**
     * Resolve um campo dando prioridade ao valor da folha FINAL.
     * Preserva os valores e fórmulas das duas origens.
     */
    private function resolverCampoComFinal(
        array $individual,
        array $final
    ): array {
        $valorIndividual = $individual['valor'] ?? null;
        $formulaIndividual = $individual['formula'] ?? null;
        $valorFinal = $final['valor'] ?? null;
        $formulaFinal = $final['formula'] ?? null;

        $finalPreenchida = $valorFinal !== null
            && (! is_string($valorFinal) || trim($valorFinal) !== '');

        $individualPreenchido = $valorIndividual !== null
            && (! is_string($valorIndividual) || trim($valorIndividual) !== '');

        if ($finalPreenchida) {
            $valor = $valorFinal;
            $formula = $formulaFinal;
            $origem = 'final';
        } elseif ($individualPreenchido) {
            $valor = $valorIndividual;
            $formula = $formulaIndividual;
            $origem = 'folha_individual';
        } else {
            $valor = null;
            $formula = null;
            $origem = 'sem_valor';
        }

        return [
            'valor' => $valor,
            'formula' => $formula,
            'origem' => $origem,
            'valor_individual' => $valorIndividual,
            'formula_individual' => $formulaIndividual,
            'valor_final' => $valorFinal,
            'formula_final' => $formulaFinal,
        ];
    }

    /**
     * Lê os valores consolidados da disciplina na folha FINAL.
     *
     * @param array{nome: string, intervalo: string, colunas: array<string, string>} $bloco
     * @return array<string, array{valor: int|float|string|null, formula: ?string}>
     */
    private function lerCamposBlocoFinal(
        Worksheet $folha,
        array $bloco,
        int $linha
    ): array {
        $resultado = [];

        foreach ($bloco['colunas'] as $campo => $coluna) {
            $resultado[strtolower($campo)] = $this->lerCampo(
                $folha,
                $coluna,
                $linha
            );
        }

        return $resultado;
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
        array $colunasIdentificacao,
        array &$anomalias
    ): void {
        $linhaIdentificacao = $colunasIdentificacao['linha_cabecalho'];

        $esperados = [
            $colunasIdentificacao['numero'].$linhaIdentificacao => 'Nº',
            $colunasIdentificacao['nome'].$linhaIdentificacao => 'NOME DO ALUNO',
            'AT15' => 'RESULTADO',
            'AV15' => 'Q.HONRA',
        ];

        $ultimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
            $folha->getHighestDataColumn()
        );

        $sequenciaEsperada = ['MT1', 'MT2', 'MT3', 'MFD'];
        $cabecalhoAvaliacoesEncontrado = false;

        for (
            $linha = 1;
            $linha <= min(40, $folha->getHighestDataRow());
            $linha++
        ) {
            for ($indice = 1; $indice <= $ultimaColuna - 3; $indice++) {
                $sequenciaLida = [];

                foreach (range(0, 3) as $deslocamento) {
                    $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                        $indice + $deslocamento
                    );

                    $sequenciaLida[] = $this->normalizarRotulo(
                        $this->valorCalculado(
                            $folha,
                            $coluna.$linha
                        )
                    );
                }

                if ($sequenciaLida !== $sequenciaEsperada) {
                    continue;
                }

                foreach ($sequenciaEsperada as $deslocamento => $rotulo) {
                    $coluna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                        $indice + $deslocamento
                    );

                    $esperados[$coluna.$linha] = $rotulo;
                }

                $cabecalhoAvaliacoesEncontrado = true;
                break 2;
            }
        }

        foreach ($esperados as $celula => $esperado) {
            $valor = $this->valorCalculado($folha, $celula);
            $lido = $this->normalizarRotulo($valor);

            if ($lido !== $this->normalizarRotulo($esperado)) {
                $anomalias[] = [
                    'tipo' => 'CABECALHO_DIVERGENTE',
                    'celula' => $celula,
                    'esperado' => $esperado,
                    'lido' => $this->texto($valor),
                ];
            }
        }
    }

    /**
     * @return array<string, array{nome: string, colunas: array<string, string>}>
     */
    /**
     * @param array<string, array<string, mixed>> $dadosDisciplinas
     * @return array<string, array{nome: string, folha: string, colunas: array<string, string>}>
     */
    private function mapaDisciplinas(array $dadosDisciplinas): array
    {
        $resultado = [];

        foreach ($dadosDisciplinas as $chave => $configuracao) {
            $resultado[$chave] = [
                'nome' => $configuracao['nome'],
                'folha' => $configuracao['folha'],
                'colunas' => $configuracao['colunas'],
                'bloco_final' => $configuracao['bloco_final'] ?? null,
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
        Worksheet $folhaReferencia,
        array $colunasReferencia,
        array $colunasFinal,
        array &$anomalias
    ): void {
        $referencia = $this->interpretarFormulaReferencia($formula);

        if ($referencia === null) {
            $anomalias[] = [
                'tipo' => 'FORMULA_NOME_NAO_RECONHECIDA',
                'linha_origem' => $linha,
                'formula' => $formula,
            ];

            return;
        }

        $linhaEsperada = $colunasReferencia['linha_inicial']
            + ($linha - $colunasFinal['linha_inicial']);

        $folhaEsperada = $folhaReferencia->getTitle();
        $colunaEsperada = mb_strtoupper($colunasReferencia['nome']);

        $folhaCorreta = mb_strtoupper($referencia['folha'])
            === mb_strtoupper($folhaEsperada);

        $colunaCorreta = $referencia['coluna'] === $colunaEsperada;
        $linhaCorreta = $referencia['linha'] === $linhaEsperada;

        if (! $folhaCorreta || ! $colunaCorreta || ! $linhaCorreta) {
            $anomalias[] = [
                'tipo' => 'FORMULA_NOME_FORA_DA_SEQUENCIA',
                'linha_origem' => $linha,
                'formula' => $formula,
                'folha_referenciada' => $referencia['folha'],
                'folha_referenciada_esperada' => $folhaEsperada,
                'coluna_referenciada' => $referencia['coluna'],
                'coluna_referenciada_esperada' => $colunaEsperada,
                'linha_referenciada' => $referencia['linha'],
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
        int $linhaInicial,
        array &$anomalias
    ): void {
        $temValores = false;

        for (
            $linha = $linhaInicial;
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
