<?php

namespace App\Services\Tenant\Historico;

use App\Imports\Historico\PautaFinalReader;
use App\Models\Tenant\Disciplina;
use App\Models\Tenant\HistoricoNota;
use App\Models\Tenant\HistoricoResultado;
use App\Models\Tenant\ImportBatch;
use App\Models\Tenant\ImportBatchAluno;
use App\Models\Tenant\ImportRow;
use App\Models\Tenant\TurmaAluno;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ImportarHistoricoService
{
    /**
     * Compatibilidade temporária com a validação de lotes na confirmação.
     *
     * A preparação já utiliza as disciplinas detectadas pelo reader.
     * Esta constante será removida quando a confirmação também for dinâmica.
     */
    private const DISCIPLINAS = [
        'portugues',
        'ingles',
        'matematica',
        'tlp',
        'tic',
        'oae',
        'base_de_dados',
        'fai',
    ];

    private string $requestId = '';

    private string $operacao = '';

    private string $etapa = '';

    private array $contextoLog = [];

    public function __construct(
        private readonly PautaFinalReader $reader,
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    */

    private function iniciarLog(
        string $operacao,
        array $contexto = []
    ): void {
        $this->requestId = (string) Str::uuid();
        $this->operacao = $operacao;
        $this->etapa = 'inicio';

        $tenant = null;

        try {
            if (function_exists('tenant')) {
                $instancia = tenant();

                if ($instancia) {
                    $tenant = $instancia->getTenantKey();
                }
            }
        } catch (Throwable $e) {
            $tenant = 'indisponivel';
        }

        $this->contextoLog = array_merge([
            'request_id' => $this->requestId,
            'operacao' => $operacao,
            'tenant' => $tenant,
            'timestamp' => now()->toDateTimeString(),
        ], $contexto);

        $this->logInfo('OPERAÇÃO INICIADA', [
            'contexto' => $this->contextoLog,
        ]);
    }

    private function definirEtapa(
        string $etapa,
        array $contexto = []
    ): void {
        $this->etapa = $etapa;

        $this->logInfo('ETAPA INICIADA: ' . $etapa, $contexto);
    }

    private function logInfo(
        string $mensagem,
        array $contexto = []
    ): void {
        Log::channel('historico_importacao')->info(
            '[HISTORICO_SERVICE] ' . $mensagem,
            array_merge($this->contextoLog, [
                'etapa' => $this->etapa,
            ], $contexto)
        );
    }

    private function logDebug(
        string $mensagem,
        array $contexto = []
    ): void {
        Log::channel('historico_importacao')->debug(
            '[HISTORICO_SERVICE] ' . $mensagem,
            array_merge($this->contextoLog, [
                'etapa' => $this->etapa,
            ], $contexto)
        );
    }

    private function logWarning(
        string $mensagem,
        array $contexto = []
    ): void {
        Log::channel('historico_importacao')->warning(
            '[HISTORICO_SERVICE] ' . $mensagem,
            array_merge($this->contextoLog, [
                'etapa' => $this->etapa,
            ], $contexto)
        );
    }

    private function logError(
        string $mensagem,
        array $contexto = []
    ): void {
        Log::channel('historico_importacao')->error(
            '[HISTORICO_SERVICE] ' . $mensagem,
            array_merge($this->contextoLog, [
                'etapa' => $this->etapa,
            ], $contexto)
        );
    }

    private function registarExcecao(
        Throwable $e,
        string $mensagem = 'OPERAÇÃO FALHOU'
    ): void {
        $this->logError($mensagem, [
            'exception' => get_class($e),
            'exception_message' => $e->getMessage(),
            'exception_code' => $e->getCode(),
            'exception_file' => $e->getFile(),
            'exception_line' => $e->getLine(),
            'exception_trace' => $e->getTraceAsString(),
        ]);
    }

    private function concluirLog(
        array $contexto = []
    ): void {
        $this->definirEtapa('concluido');

        $this->logInfo('OPERAÇÃO CONCLUÍDA', $contexto);
    }

    /*
    |--------------------------------------------------------------------------
    | Preparação do lote
    |--------------------------------------------------------------------------
    */

    /**
     * Cria um lote de pré-visualização.
     *
     * Não grava em historico_notas nem em historico_resultados.
     *
     * @param array{
     *     turma_id: string,
     *     ano_lectivo_id: string,
     *     modo?: string
     * } $contexto
     */

    public function preparar(
        array $contexto,
        string $filePath,
        string $ficheiroNome,
        Model $user,
    ): ImportBatch {
        $this->iniciarLog('preparar', [
            'turma_id' => $contexto['turma_id'] ?? null,
            'ano_lectivo_id' => $contexto['ano_lectivo_id'] ?? null,
            'modo_recebido' => $contexto['modo'] ?? null,
            'ficheiro_nome' => $ficheiroNome,
            'ficheiro_path' => $filePath,
            'utilizador_id' => $user->getAuthIdentifier(),
            'utilizador_model' => get_class($user),
        ]);

        /*
     * A variável é partilhada com a transacção.
     * Assim, o catch consegue identificar a etapa exacta
     * em que ocorreu uma falha dentro da closure.
     */
        $etapaAtual = 'validar_ficheiro';

        try {
            $this->validarFicheiro($filePath);

            $tamanhoFicheiro = filesize($filePath);

            $this->logInfo('FICHEIRO VALIDADO', [
                'tamanho_bytes' => $tamanhoFicheiro,
                'extensao' => pathinfo($ficheiroNome, PATHINFO_EXTENSION),
            ]);

            /*
         * HASH DO FICHEIRO
         */
            $etapaAtual = 'calcular_hash';

            $this->definirEtapa($etapaAtual);

            $hash = hash_file('sha256', $filePath);

            if ($hash === false) {
                throw new RuntimeException(
                    'Não foi possível calcular o hash do ficheiro.'
                );
            }

            $this->logInfo('HASH CALCULADO', [
                'ficheiro_hash' => $hash,
            ]);

            /*
         * VERIFICAR FICHEIRO JÁ IMPORTADO
         */
            $etapaAtual = 'verificar_ficheiro_duplicado';

            $this->definirEtapa($etapaAtual);

            $jaImportado = ImportBatch::query()
                ->where('ficheiro_hash', $hash)
                ->where('estado', 'CONFIRMADO')
                ->exists();

            $this->logInfo('VERIFICAÇÃO DE DUPLICAÇÃO CONCLUÍDA', [
                'ja_importado' => $jaImportado,
                'ficheiro_hash' => $hash,
            ]);

            if ($jaImportado) {
                $this->logWarning(
                    'FICHEIRO JÁ POSSUI LOTE CONFIRMADO'
                );

                throw ValidationException::withMessages([
                    'ficheiro' => 'Este ficheiro já possui um lote confirmado.',
                ]);
            }

            /*
         * LER EXCEL
         */
            $etapaAtual = 'ler_pauta_excel';

            $this->definirEtapa($etapaAtual);

            $inicioLeitura = microtime(true);

            $pauta = $this->reader->ler($filePath);

            $this->logInfo('LEITURA DO EXCEL CONCLUÍDA', [
                'duracao_segundos' => round(
                    microtime(true) - $inicioLeitura,
                    4
                ),
                'folha_origem' => $pauta['folha_origem'] ?? null,
                'classificacao_folha' => $pauta['classificacao_folha'] ?? null,
                'total_alunos' => count($pauta['alunos'] ?? []),
                'total_disciplinas' => count($pauta['disciplinas'] ?? []),
                'ano_lectivo_lido' => $pauta['ano_lectivo_lido'] ?? null,
                'classe_lida' => $pauta['classe_lida'] ?? null,
                'curso_lido' => $pauta['curso_lido'] ?? null,
                'sala_lida' => $pauta['sala_lida'] ?? null,
                'anomalias' => $pauta['anomalias'] ?? [],
            ]);

            /*
         * VALIDAR PAUTA E OBTER DISCIPLINAS DINÂMICAS
         */
            $etapaAtual = 'validar_estrutura_pauta';

            $this->definirEtapa($etapaAtual);

            $this->validarPauta($pauta);

            $disciplinasEsperadas = array_keys($pauta['disciplinas']);

            $this->logInfo('ESTRUTURA DA PAUTA VALIDADA', [
                'folha_origem' => $pauta['folha_origem'],
                'classificacao_folha' => $pauta['classificacao_folha'],
                'total_alunos' => count($pauta['alunos']),
                'total_disciplinas' => count($disciplinasEsperadas),
                'disciplinas_esperadas' => $disciplinasEsperadas,
            ]);

            $turmaId = $contexto['turma_id'];
            $anoLectivoId = $contexto['ano_lectivo_id'];

            /*
         * OBTER MATRÍCULAS
         */
            $etapaAtual = 'obter_matriculas';

            $this->definirEtapa($etapaAtual, [
                'turma_id' => $turmaId,
                'ano_lectivo_id' => $anoLectivoId,
            ]);

            $matriculas = $this->obterMatriculas(
                $turmaId,
                $anoLectivoId
            );

            $totalMatriculas = 0;

            foreach ($matriculas as $grupo) {
                $totalMatriculas += count($grupo);
            }

            $this->logInfo('MATRÍCULAS CARREGADAS', [
                'total_nomes_normalizados' => count($matriculas),
                'total_matriculas' => $totalMatriculas,
                'turma_id' => $turmaId,
                'ano_lectivo_id' => $anoLectivoId,
            ]);

            /*
         * OBTER CATÁLOGO DE DISCIPLINAS
         */
            $etapaAtual = 'obter_catalogo_disciplinas';

            $this->definirEtapa($etapaAtual);

            $disciplinasCatalogo = $this->obterDisciplinasCatalogo();

            $this->logInfo('CATÁLOGO DE DISCIPLINAS CARREGADO', [
                'total_disciplinas_resolvidas' => count($disciplinasCatalogo),
                'disciplinas' => array_keys($disciplinasCatalogo),
            ]);

            /*
         * INICIAR TRANSAÇÃO
         */
            $etapaAtual = 'iniciar_transacao';

            $this->definirEtapa($etapaAtual);

            $inicioTransacao = microtime(true);

            $batch = DB::transaction(function () use (
                $pauta,
                $ficheiroNome,
                $hash,
                $user,
                $matriculas,
                $disciplinasCatalogo,
                $disciplinasEsperadas,
                $anoLectivoId,
                $turmaId,
                &$etapaAtual
            ): ImportBatch {
                /*
             * CRIAR BATCH
             */
                $etapaAtual = 'criar_batch';

                $this->definirEtapa($etapaAtual);

                $batch = ImportBatch::query()->create([
                    'user_id' => $user->getAuthIdentifier(),
                    'ficheiro_nome' => $ficheiroNome,
                    'ficheiro_hash' => $hash,
                    'turma_id' => $turmaId,
                    'ano_lectivo_id' => $anoLectivoId,
                    'modo' => 'PAUTA_FINAL',
                    'estado' => 'PREVIA',
                    'contadores' => [],
                ]);

                $this->logInfo('LOTE CRIADO', [
                    'batch_id' => $batch->id,
                    'estado' => $batch->estado,
                    'ficheiro_hash' => $hash,
                ]);

                /*
             * CONTADORES
             */
                $etapaAtual = 'inicializar_contadores';

                $this->definirEtapa($etapaAtual);

                $contadores = [
                    'folha_origem' => $pauta['folha_origem'],
                    'ano_lectivo_lido' => $pauta['ano_lectivo_lido'] ?? null,
                    'ano_lectivo_id_seleccionado' => $anoLectivoId,
                    'classe_lida' => $pauta['classe_lida'] ?? null,
                    'curso_lido' => $pauta['curso_lido'] ?? null,
                    'sala_lida' => $pauta['sala_lida'] ?? null,
                    'alunos_lidos' => count($pauta['alunos']),
                    'alunos_resolvidos' => 0,
                    'alunos_pendentes' => 0,
                    'alunos_ambiguos' => 0,
                    'disciplinas_chaves' => $disciplinasEsperadas,
                    'disciplinas_processadas' => 0,
                    'linhas_criadas' => 0,
                    'disciplinas_nao_resolvidas' => [],
                    'observacoes_documentais' => $pauta['observacoes_documentais'] ?? [],
                    'anomalias_reader' => $pauta['anomalias'] ?? [],
                ];

                /*
             * PROCESSAR ALUNOS
             */
                foreach ($pauta['alunos'] as $indice => $alunoPauta) {
                    $etapaAtual = 'processar_aluno';

                    $nomeLido = (string) (
                        $alunoPauta['aluno_nome_lido'] ?? ''
                    );

                    $linhaOrigem = $alunoPauta['linha_origem'] ?? null;

                    $this->definirEtapa($etapaAtual, [
                        'batch_id' => $batch->id,
                        'indice_aluno' => $indice,
                        'linha_origem' => $linhaOrigem,
                        'nome_aluno' => $nomeLido,
                    ]);

                    /*
                 * RESOLVER ALUNO
                 */
                    $etapaAtual = 'resolver_aluno';

                    $resolucao = $this->resolverAluno(
                        $nomeLido,
                        $matriculas
                    );

                    $this->logInfo('RESULTADO DA RESOLUÇÃO DO ALUNO', [
                        'nome_aluno' => $nomeLido,
                        'estado_resolucao' => $resolucao['estado'],
                        'aluno_id' => $resolucao['aluno_id'],
                        'turma_aluno_id' => $resolucao['turma_aluno_id'],
                        'motivos' => $resolucao['motivos'],
                    ]);

                    /*
                 * RESULTADO FINAL E QUADRO DE HONRA
                 */
                    $etapaAtual = 'ler_dados_globais_aluno';

                    $resultadoFinal = $this->valorCampo(
                        $alunoPauta['resultado_final'] ?? null
                    );

                    $quadroHonra = $this->decimalCampo(
                        $this->valorCampo(
                            $alunoPauta['quadro_honra'] ?? null
                        )
                    );

                    /*
                 * CRIAR REGISTO DO ALUNO NO LOTE
                 */
                    $etapaAtual = 'criar_batch_aluno';

                    $batchAluno = ImportBatchAluno::query()->create([
                        'import_batch_id' => $batch->id,
                        'aluno_id' => $resolucao['aluno_id'],
                        'turma_aluno_id' => $resolucao['turma_aluno_id'],
                        'numero_pauta' => $this->numeroInteiro(
                            $this->valorCampo(
                                $alunoPauta['numero_pauta'] ?? null
                            )
                        ),
                        'nome_original' => $nomeLido,
                        'formula_nome_original' => $this->formulaCampo(
                            $alunoPauta['aluno_nome_lido'] ?? null
                        ) ?? (
                            is_string($alunoPauta['aluno_nome_formula'] ?? null)
                            ? $alunoPauta['aluno_nome_formula']
                            : null
                        ),
                        'resultado_final' => $this->textoCampo($resultadoFinal),
                        'quadro_honra' => $quadroHonra,
                        'estado_resolucao' => $resolucao['estado'],
                        'motivos_json' => $resolucao['motivos'],
                    ]);

                    $this->logInfo('ALUNO ADICIONADO AO LOTE', [
                        'batch_id' => $batch->id,
                        'batch_aluno_id' => $batchAluno->id,
                        'nome_aluno' => $nomeLido,
                        'estado_resolucao' => $resolucao['estado'],
                    ]);

                    /*
                 * ACTUALIZAR CONTADORES DE ALUNOS
                 */
                    if ($resolucao['estado'] === 'RESOLVIDO') {
                        $contadores['alunos_resolvidos']++;
                    } elseif ($resolucao['estado'] === 'AMBIGUO') {
                        $contadores['alunos_ambiguos']++;
                    } else {
                        $contadores['alunos_pendentes']++;
                    }

                    /*
                 * PROCESSAR DISCIPLINAS DO ALUNO
                 */
                    $disciplinasAluno = $alunoPauta['disciplinas'] ?? [];

                    foreach ($disciplinasEsperadas as $chaveDisciplina) {
                        $etapaAtual = 'processar_disciplina';

                        $dadosDisciplina = $disciplinasAluno[$chaveDisciplina] ?? [];

                        if (! is_array($dadosDisciplina)) {
                            $dadosDisciplina = [];
                        }

                        $nomeDisciplina = $pauta['disciplinas'][$chaveDisciplina]['nome'] ?? null;

                        $this->logDebug('PROCESSAMENTO DA DISCIPLINA', [
                            'batch_id' => $batch->id,
                            'batch_aluno_id' => $batchAluno->id,
                            'nome_aluno' => $nomeLido,
                            'chave_disciplina' => $chaveDisciplina,
                            'nome_disciplina' => $nomeDisciplina,
                        ]);

                        /*
                     * RESOLVER DISCIPLINA
                     */
                        $etapaAtual = 'resolver_disciplina';

                        if (
                            ! is_string($nomeDisciplina)
                            || trim($nomeDisciplina) === ''
                        ) {
                            $disciplinaId = null;
                            $disciplinaEstado = 'NAO_RESOLVIDA';

                            $this->registarDisciplinaNaoResolvida(
                                $contadores,
                                $chaveDisciplina,
                                null,
                                'NOME_DISCIPLINA_AUSENTE_NO_READER'
                            );

                            $this->logWarning(
                                'NOME DA DISCIPLINA AUSENTE NO READER',
                                [
                                    'chave_disciplina' => $chaveDisciplina,
                                    'nome_aluno' => $nomeLido,
                                ]
                            );
                        } else {
                            $chaveCatalogo = $this->normalizarTexto(
                                $nomeDisciplina
                            );

                            $disciplinaId = $disciplinasCatalogo[$chaveCatalogo] ?? null;

                            $disciplinaEstado = $disciplinaId !== null
                                ? 'RESOLVIDA'
                                : 'NAO_RESOLVIDA';

                            if ($disciplinaId === null) {
                                $this->registarDisciplinaNaoResolvida(
                                    $contadores,
                                    $chaveDisciplina,
                                    $nomeDisciplina,
                                    'DISCIPLINA_NAO_ENCONTRADA_OU_DUPLICADA_NO_CATALOGO'
                                );

                                $this->logWarning(
                                    'DISCIPLINA NÃO RESOLVIDA',
                                    [
                                        'chave_disciplina' => $chaveDisciplina,
                                        'nome_disciplina' => $nomeDisciplina,
                                        'chave_normalizada' => $chaveCatalogo,
                                        'nome_aluno' => $nomeLido,
                                    ]
                                );
                            } else {
                                $this->logDebug('DISCIPLINA RESOLVIDA', [
                                    'chave_disciplina' => $chaveDisciplina,
                                    'nome_disciplina' => $nomeDisciplina,
                                    'disciplina_id' => $disciplinaId,
                                ]);
                            }
                        }

                        /*
                     * EXTRAIR VALORES E FÓRMULAS
                     */
                        $etapaAtual = 'extrair_valores_disciplina';

                        $campos = [
                            'mt1',
                            'mt2',
                            'mt3',
                            'mfd',
                            'faltas_injustificadas',
                        ];

                        /*
                     * PRESERVAR DINAMICAMENTE AS AVALIAÇÕES ORIGINAIS.
                     *
                     * Inclui MAC, NPP (PP), NPT (PT), FI, EX, MF
                     * e outros campos trimestrais reconhecidos pelo leitor.
                     */
                        foreach (array_keys($dadosDisciplina) as $campoOrigem) {
                            if (
                                is_string($campoOrigem)
                                && preg_match(
                                    '/^(?:mac|npp|npt|mt|mfd|fi|ex|mf)(?:_?\\d+|_anual)?$/i',
                                    $campoOrigem
                                )
                            ) {
                                $campos[] = $campoOrigem;
                            }
                        }

                        $campos = array_values(array_unique($campos));

                        $valores = [];
                        $formulas = [];

                        foreach ($campos as $campo) {
                            $celula = $dadosDisciplina[$campo] ?? null;

                            $valores[$campo] = $this->valorCampo($celula);

                            $formula = $this->formulaCampo($celula);

                            if ($formula !== null) {
                                $formulas[$campo] = $formula;
                            }
                        }

                        $estados = [
                            'mt1_estado' => $this->estadoCampo($valores['mt1']),
                            'mt2_estado' => $this->estadoCampo($valores['mt2']),
                            'mt3_estado' => $this->estadoCampo($valores['mt3']),
                            'mfd_estado' => $this->estadoCampo($valores['mfd']),
                        ];

                        $this->logDebug('VALORES DA DISCIPLINA EXTRAÍDOS', [
                            'nome_aluno' => $nomeLido,
                            'chave_disciplina' => $chaveDisciplina,
                            'valores' => $valores,
                            'estados' => $estados,
                            'campos_com_formula' => array_keys($formulas),
                        ]);

                        /*
                     * CRIAR LINHA
                     */
                        $etapaAtual = 'criar_import_row';

                        $linha = ImportRow::query()->create([
                            'import_batch_id' => $batch->id,
                            'import_batch_aluno_id' => $batchAluno->id,

                            'folha_origem' => $pauta['folha_origem'],
                            'linha_origem' => $linhaOrigem,

                            'disciplina_id' => $disciplinaId,
                            'disciplina_lida' => $nomeDisciplina,
                            'disciplina_estado' => $disciplinaEstado,

                            'mt1' => $this->notaInteira($valores['mt1']),
                            'mt2' => $this->notaInteira($valores['mt2']),
                            'mt3' => $this->notaInteira($valores['mt3']),
                            'mfd' => $this->notaInteira($valores['mfd']),

                            'mt1_estado' => $estados['mt1_estado'],
                            'mt2_estado' => $estados['mt2_estado'],
                            'mt3_estado' => $estados['mt3_estado'],
                            'mfd_estado' => $estados['mfd_estado'],

                            'faltas_injustificadas' => $this->decimalCampo(
                                $valores['faltas_injustificadas']
                            ),

                            'estado' => 'PENDENTE',

                            'motivos_json' => $this->motivosDaLinha(
                                $resolucao,
                                $disciplinaEstado,
                                $estados
                            ),

                            'dados_origem_json' => [
                                'disciplina_chave' => $chaveDisciplina,
                                'disciplina_nome' => $nomeDisciplina,
                                'valores' => $valores,
                                'avaliacoes_documentais' => (
                                    $dadosDisciplina['avaliacoes_documentais'] ?? []
                                ),
                                'resultado_final_aluno' => $resultadoFinal,
                                'quadro_honra_aluno' => $quadroHonra,
                                'numero_pauta' => $this->valorCampo(
                                    $alunoPauta['numero_pauta'] ?? null
                                ),
                                'numero_pauta_formula' => $this->formulaCampo(
                                    $alunoPauta['numero_pauta'] ?? null
                                ) ?? ($alunoPauta['numero_pauta_formula'] ?? null),
                                'nome_original' => $nomeLido,
                                'linha_origem' => $linhaOrigem,
                            ],

                            'formulas_json' => [
                                'nome' => $this->formulaCampo(
                                    $alunoPauta['aluno_nome_lido'] ?? null
                                ) ?? ($alunoPauta['aluno_nome_formula'] ?? null),
                                'numero_pauta' => $this->formulaCampo(
                                    $alunoPauta['numero_pauta'] ?? null
                                ) ?? ($alunoPauta['numero_pauta_formula'] ?? null),
                                'disciplinas' => $formulas,
                            ],
                        ]);

                        $contadores['linhas_criadas']++;
                        $contadores['disciplinas_processadas']++;

                        $this->logDebug('LINHA DE IMPORTAÇÃO CRIADA', [
                            'import_row_id' => $linha->id,
                            'batch_id' => $batch->id,
                            'batch_aluno_id' => $batchAluno->id,
                            'nome_aluno' => $nomeLido,
                            'disciplina' => $nomeDisciplina,
                            'disciplina_id' => $disciplinaId,
                            'disciplina_estado' => $disciplinaEstado,
                            'estado' => $linha->estado,
                        ]);
                    }

                    $this->logInfo('ALUNO PROCESSADO', [
                        'batch_id' => $batch->id,
                        'batch_aluno_id' => $batchAluno->id,
                        'nome_aluno' => $nomeLido,
                        'estado_resolucao' => $resolucao['estado'],
                        'linhas_acumuladas' => $contadores['linhas_criadas'],
                    ]);
                }

                /*
             * ACTUALIZAR CONTADORES DO LOTE
             */
                $etapaAtual = 'actualizar_contadores';

                $this->definirEtapa($etapaAtual, [
                    'batch_id' => $batch->id,
                ]);

                $batch->update([
                    'contadores' => $contadores,
                ]);

                $this->logInfo('CONTADORES ACTUALIZADOS', [
                    'batch_id' => $batch->id,
                    'contadores' => $contadores,
                ]);

                /*
             * DEVOLVER LOTE COMPLETO
             */
                $etapaAtual = 'carregar_lote_final';

                $this->definirEtapa($etapaAtual);

                $resultado = $batch->fresh([
                    'alunos',
                    'rows',
                ]);

                $this->logInfo('LOTE DE PRÉ-VISUALIZAÇÃO PREPARADO', [
                    'batch_id' => $batch->id,
                    'total_alunos' => $resultado->alunos->count(),
                    'total_linhas' => $resultado->rows->count(),
                ]);

                return $resultado;
            });

            $this->concluirLog([
                'batch_id' => $batch->id,
                'estado' => $batch->estado,
                'total_alunos' => $batch->alunos->count(),
                'total_linhas' => $batch->rows->count(),
                'duracao_transacao_segundos' => round(
                    microtime(true) - $inicioTransacao,
                    4
                ),
            ]);

            return $batch;
        } catch (Throwable $e) {
            $this->etapa = $etapaAtual;

            $this->registarExcecao(
                $e,
                'FALHA AO PREPARAR IMPORTAÇÃO HISTÓRICA'
            );

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Confirmação
    |--------------------------------------------------------------------------
    */

    /**
     * Confirma o lote de forma atómica.
     *
     * Bloqueia todos os lotes com o mesmo hash em ordem determinística.
     */

    public function confirmar(ImportBatch $batch): ImportBatch
    {
        $this->iniciarLog('confirmar', [
            'batch_id' => $batch->id,
            'ficheiro_hash' => $batch->ficheiro_hash,
            'estado_actual' => $batch->estado,
            'turma_id' => $batch->turma_id,
            'ano_lectivo_id' => $batch->ano_lectivo_id,
        ]);

        $etapaAtual = 'iniciar_transacao_confirmacao';

        try {
            $inicio = microtime(true);

            $resultado = DB::transaction(function () use (
                $batch,
                &$etapaAtual
            ): ImportBatch {
                /*
             * BLOQUEAR LOTES COM O MESMO HASH
             */

                $etapaAtual = 'bloquear_lotes_mesmo_hash';

                $this->definirEtapa($etapaAtual, [
                    'batch_id' => $batch->id,
                    'ficheiro_hash' => $batch->ficheiro_hash,
                ]);

                $chavePrimaria = $batch->getKeyName();
                $idBatch = $batch->getKey();

                $lotesMesmoFicheiro = ImportBatch::query()
                    ->where('ficheiro_hash', $batch->ficheiro_hash)
                    ->orderBy($chavePrimaria)
                    ->lockForUpdate()
                    ->get();

                $this->logInfo('LOTES COM O MESMO HASH BLOQUEADOS', [
                    'batch_id' => $idBatch,
                    'total_lotes' => $lotesMesmoFicheiro->count(),
                ]);

                $batchBloqueado = $lotesMesmoFicheiro->firstWhere(
                    $chavePrimaria,
                    $idBatch
                );

                if (! $batchBloqueado) {
                    throw ValidationException::withMessages([
                        'batch' => 'O lote indicado já não existe ou não está acessível.',
                    ]);
                }

                /*
             * VALIDAR ESTADO
             */

                $etapaAtual = 'validar_estado_batch';

                $this->definirEtapa($etapaAtual, [
                    'batch_id' => $batchBloqueado->id,
                    'estado' => $batchBloqueado->estado,
                ]);

                if ($batchBloqueado->estado !== 'PREVIA') {
                    throw ValidationException::withMessages([
                        'batch' => 'Apenas lotes em pré-visualização podem ser confirmados.',
                    ]);
                }

                /*
             * OBTER DISCIPLINAS ESPERADAS PELO LOTE
             *
             * Recupera as disciplinas persistidas durante a preparação.
             * Lotes antigos utilizam o fallback legado do método auxiliar.
             */

                $etapaAtual = 'obter_disciplinas_esperadas';

                $disciplinasEsperadas = $this->obterDisciplinasEsperadasDoLote(
                    $batchBloqueado
                );

                $this->logInfo('DISCIPLINAS ESPERADAS DO LOTE', [
                    'batch_id' => $batchBloqueado->id,
                    'total_disciplinas' => count($disciplinasEsperadas),
                    'disciplinas' => $disciplinasEsperadas,
                ]);

                /*
             * VERIFICAR OUTRO LOTE CONFIRMADO
             */

                $etapaAtual = 'verificar_lote_confirmado';

                $outroLoteConfirmado = $lotesMesmoFicheiro->contains(
                    fn(ImportBatch $item): bool =>
                    $item->getKey() !== $idBatch
                        && $item->estado === 'CONFIRMADO'
                );

                if ($outroLoteConfirmado) {
                    throw ValidationException::withMessages([
                        'ficheiro' => 'Este ficheiro já foi confirmado noutro lote.',
                    ]);
                }

                /*
             * CARREGAR ALUNOS
             */

                $etapaAtual = 'carregar_alunos_batch';

                $this->definirEtapa($etapaAtual);

                $alunos = ImportBatchAluno::query()
                    ->where('import_batch_id', $batchBloqueado->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $this->logInfo('ALUNOS DO LOTE CARREGADOS', [
                    'batch_id' => $batchBloqueado->id,
                    'total_alunos' => $alunos->count(),
                ]);

                if ($alunos->isEmpty()) {
                    throw ValidationException::withMessages([
                        'batch' => 'O lote não contém alunos.',
                    ]);
                }

                $matriculasProcessadas = [];

                /*
             * PROCESSAR CADA ALUNO
             */

                foreach ($alunos as $indiceAluno => $aluno) {
                    $etapaAtual = 'validar_aluno';

                    $this->definirEtapa($etapaAtual, [
                        'batch_id' => $batchBloqueado->id,
                        'batch_aluno_id' => $aluno->id,
                        'nome_aluno' => $aluno->nome_original,
                        'indice_aluno' => $indiceAluno,
                    ]);

                    if (
                        $aluno->estado_resolucao !== 'RESOLVIDO'
                        || ! $aluno->aluno_id
                        || ! $aluno->turma_aluno_id
                    ) {
                        $this->logWarning('ALUNO NÃO RESOLVIDO', [
                            'batch_aluno_id' => $aluno->id,
                            'nome_aluno' => $aluno->nome_original,
                            'estado_resolucao' => $aluno->estado_resolucao,
                            'aluno_id' => $aluno->aluno_id,
                            'turma_aluno_id' => $aluno->turma_aluno_id,
                        ]);

                        throw ValidationException::withMessages([
                            'alunos' => "O aluno {$aluno->nome_original} não está resolvido.",
                        ]);
                    }

                    /*
                 * EVITAR MATRÍCULA REPETIDA NO LOTE
                 */

                    $etapaAtual = 'verificar_matricula_duplicada';

                    if (isset($matriculasProcessadas[$aluno->turma_aluno_id])) {
                        throw ValidationException::withMessages([
                            'alunos' => "A matrícula de {$aluno->nome_original} aparece mais de uma vez no lote.",
                        ]);
                    }

                    $matriculasProcessadas[$aluno->turma_aluno_id] = true;

                    /*
                 * VALIDAR MATRÍCULA
                 */

                    $etapaAtual = 'validar_matricula';

                    $matricula = TurmaAluno::query()
                        ->whereKey($aluno->turma_aluno_id)
                        ->where('aluno_id', $aluno->aluno_id)
                        ->where('turma_id', $batchBloqueado->turma_id)
                        ->where('ano_lectivo_id', $batchBloqueado->ano_lectivo_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $matricula) {
                        $this->logWarning('MATRÍCULA NÃO ENCONTRADA', [
                            'batch_aluno_id' => $aluno->id,
                            'aluno_id' => $aluno->aluno_id,
                            'turma_aluno_id' => $aluno->turma_aluno_id,
                        ]);

                        throw ValidationException::withMessages([
                            'matricula' => "A matrícula de {$aluno->nome_original} já não corresponde à turma e ao ano seleccionados.",
                        ]);
                    }

                    $this->logDebug('MATRÍCULA VALIDADA', [
                        'nome_aluno' => $aluno->nome_original,
                        'turma_aluno_id' => $matricula->id,
                    ]);

                    /*
                 * CARREGAR LINHAS
                 */

                    $etapaAtual = 'carregar_linhas_aluno';

                    $linhas = ImportRow::query()
                        ->where('import_batch_id', $batchBloqueado->id)
                        ->where('import_batch_aluno_id', $aluno->id)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $this->logInfo('LINHAS DO ALUNO CARREGADAS', [
                        'batch_aluno_id' => $aluno->id,
                        'nome_aluno' => $aluno->nome_original,
                        'total_linhas' => $linhas->count(),
                    ]);

                    /*
                 * VALIDAR LINHAS COM BASE NAS DISCIPLINAS DETECTADAS
                 */

                    $etapaAtual = 'validar_linhas_aluno';

                    $this->validarLinhasDoAluno(
                        $linhas,
                        $aluno->nome_original,
                        $disciplinasEsperadas
                    );

                    $this->logInfo('LINHAS DO ALUNO VALIDADAS', [
                        'batch_aluno_id' => $aluno->id,
                        'total_linhas' => $linhas->count(),
                        'total_disciplinas_esperadas' => count($disciplinasEsperadas),
                    ]);

                    /*
                 * VERIFICAR RESULTADO HISTÓRICO EXISTENTE
                 */

                    $etapaAtual = 'verificar_historico_resultado';

                    $resultadoExistente = HistoricoResultado::query()
                        ->where('turma_aluno_id', $matricula->id)
                        ->exists();

                    if ($resultadoExistente) {
                        $this->logWarning('RESULTADO HISTÓRICO JÁ EXISTE', [
                            'turma_aluno_id' => $matricula->id,
                            'nome_aluno' => $aluno->nome_original,
                        ]);

                        throw ValidationException::withMessages([
                            'historico' => "Já existe um resultado histórico para {$aluno->nome_original}.",
                        ]);
                    }

                    /*
                 * VERIFICAR HISTÓRICOS POR DISCIPLINA
                 */

                    $etapaAtual = 'verificar_historico_disciplinas';

                    foreach ($linhas as $linha) {
                        $notaExistente = HistoricoNota::query()
                            ->where('turma_aluno_id', $matricula->id)
                            ->where('disciplina_id', $linha->disciplina_id)
                            ->exists();

                        if ($notaExistente) {
                            $this->logWarning('NOTA HISTÓRICA JÁ EXISTE', [
                                'turma_aluno_id' => $matricula->id,
                                'disciplina_id' => $linha->disciplina_id,
                                'disciplina' => $linha->disciplina_lida,
                                'nome_aluno' => $aluno->nome_original,
                            ]);

                            throw ValidationException::withMessages([
                                'historico' => "Já existe histórico da disciplina {$linha->disciplina_lida} para {$aluno->nome_original}.",
                            ]);
                        }
                    }

                    /*
                 * GRAVAR NOTAS HISTÓRICAS
                 */

                    $etapaAtual = 'gravar_historico_notas';

                    foreach ($linhas as $linha) {
                        $nota = HistoricoNota::query()->create([
                            'turma_aluno_id' => $matricula->id,
                            'aluno_id' => $matricula->aluno_id,
                            'turma_id' => $batchBloqueado->turma_id,
                            'ano_lectivo_id' => $batchBloqueado->ano_lectivo_id,
                            'disciplina_id' => $linha->disciplina_id,

                            'mt1' => $linha->mt1,
                            'mt2' => $linha->mt2,
                            'mt3' => $linha->mt3,
                            'mfd' => $linha->mfd,

                            /*
                         * Resultado global pertence a historico_resultados.
                         * Não inventar resultado ou desistência por disciplina.
                         */
                            'resultado' => null,
                            'desistencia' => false,

                            'origem' => 'IMPORTADA',
                            'import_batch_id' => $batchBloqueado->id,
                            'import_row_id' => $linha->id,
                        ]);

                        $this->logDebug('NOTA HISTÓRICA CRIADA', [
                            'historico_nota_id' => $nota->id,
                            'import_row_id' => $linha->id,
                            'batch_aluno_id' => $aluno->id,
                            'nome_aluno' => $aluno->nome_original,
                            'disciplina_id' => $linha->disciplina_id,
                            'disciplina' => $linha->disciplina_lida,
                        ]);

                        $linha->update([
                            'estado' => 'CONFIRMADA',
                        ]);

                        $this->logDebug('LINHA MARCADA COMO CONFIRMADA', [
                            'import_row_id' => $linha->id,
                        ]);
                    }

                    /*
                 * GRAVAR RESULTADO GLOBAL
                 */

                    $etapaAtual = 'gravar_historico_resultado';

                    $resultado = HistoricoResultado::query()->create([
                        'turma_aluno_id' => $matricula->id,
                        'aluno_id' => $matricula->aluno_id,
                        'turma_id' => $batchBloqueado->turma_id,
                        'ano_lectivo_id' => $batchBloqueado->ano_lectivo_id,
                        'resultado_final' => $aluno->resultado_final,
                        'quadro_honra' => $aluno->quadro_honra,
                        'import_batch_id' => $batchBloqueado->id,
                    ]);

                    $this->logInfo('RESULTADO HISTÓRICO CRIADO', [
                        'historico_resultado_id' => $resultado->id,
                        'batch_aluno_id' => $aluno->id,
                        'nome_aluno' => $aluno->nome_original,
                        'resultado_final' => $aluno->resultado_final,
                        'quadro_honra' => $aluno->quadro_honra,
                    ]);
                }

                /*
             * CONFIRMAR LOTE
             */

                $etapaAtual = 'confirmar_batch';

                $batchBloqueado->update([
                    'estado' => 'CONFIRMADO',
                    'confirmado_em' => now(),
                ]);

                $this->logInfo('LOTE MARCADO COMO CONFIRMADO', [
                    'batch_id' => $batchBloqueado->id,
                    'total_alunos' => $alunos->count(),
                ]);

                $etapaAtual = 'carregar_batch_confirmado';

                return $batchBloqueado->fresh([
                    'alunos',
                    'rows',
                ]);
            }, 3);

            $this->concluirLog([
                'batch_id' => $resultado->id,
                'estado' => $resultado->estado,
                'total_alunos' => $resultado->alunos->count(),
                'total_linhas' => $resultado->rows->count(),
                'duracao_segundos' => round(
                    microtime(true) - $inicio,
                    4
                ),
            ]);

            return $resultado;
        } catch (Throwable $e) {
            $this->etapa = $etapaAtual;

            $this->registarExcecao(
                $e,
                'FALHA AO CONFIRMAR IMPORTAÇÃO HISTÓRICA'
            );

            throw $e;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Validação das linhas
    |--------------------------------------------------------------------------
    */

    /**
     * Valida a estrutura exacta das oito linhas de cada aluno.
     */
    /**
     * Valida as linhas de cada aluno contra as disciplinas do lote.
     */
    private function validarLinhasDoAluno(
        $linhas,
        string $nomeAluno,
        array $disciplinasEsperadas
    ): void {
        $totalEsperado = count($disciplinasEsperadas);

        $this->logDebug('A VALIDAR LINHAS DO ALUNO', [
            'nome_aluno' => $nomeAluno,
            'total_linhas' => $linhas->count(),
            'total_disciplinas_esperadas' => $totalEsperado,
        ]);

        if ($linhas->count() !== $totalEsperado) {
            $this->logWarning('QUANTIDADE DE LINHAS INVÁLIDA', [
                'nome_aluno' => $nomeAluno,
                'esperado' => $totalEsperado,
                'recebido' => $linhas->count(),
            ]);

            throw ValidationException::withMessages([
                'linhas' => "O aluno {$nomeAluno} não possui exactamente as disciplinas esperadas pela pauta.",
            ]);
        }

        $chavesEncontradas = [];
        $idsDisciplinas = [];

        foreach ($linhas as $linha) {
            if (
                $linha->disciplina_estado !== 'RESOLVIDA'
                || ! $linha->disciplina_id
            ) {
                throw ValidationException::withMessages([
                    'disciplinas' => "Existem disciplinas por resolver para {$nomeAluno}.",
                ]);
            }

            $dadosOrigem = $linha->dados_origem_json;

            if (
                ! is_array($dadosOrigem)
                || ! is_string($dadosOrigem['disciplina_chave'] ?? null)
            ) {
                throw ValidationException::withMessages([
                    'disciplinas' => "Uma linha de {$nomeAluno} não contém a chave documental da disciplina.",
                ]);
            }

            $chave = $dadosOrigem['disciplina_chave'];

            if (
                ! in_array($chave, $disciplinasEsperadas, true)
                || in_array($chave, $chavesEncontradas, true)
            ) {
                throw ValidationException::withMessages([
                    'disciplinas' => "Existem disciplinas inesperadas ou repetidas para {$nomeAluno}.",
                ]);
            }

            $chavesEncontradas[] = $chave;
            $idsDisciplinas[] = (string) $linha->disciplina_id;
        }

        $chavesEsperadas = $disciplinasEsperadas;

        sort($chavesEsperadas);
        sort($chavesEncontradas);

        if ($chavesEncontradas !== $chavesEsperadas) {
            throw ValidationException::withMessages([
                'disciplinas' => "O conjunto de disciplinas de {$nomeAluno} não corresponde à pauta FINAL.",
            ]);
        }

        if (
            count(array_unique($idsDisciplinas))
            !== $totalEsperado
        ) {
            throw ValidationException::withMessages([
                'disciplinas' => "Existem disciplinas duplicadas no catálogo para {$nomeAluno}.",
            ]);
        }

        $this->logDebug('VALIDAÇÃO DAS DISCIPLINAS CONCLUÍDA', [
            'nome_aluno' => $nomeAluno,
            'total_disciplinas' => $totalEsperado,
            'disciplinas' => $chavesEncontradas,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancelamento
    |--------------------------------------------------------------------------
    */

    /**
     * Cancela um lote ainda em pré-visualização.
     */
    public function cancelar(ImportBatch $batch): ImportBatch
    {
        $this->iniciarLog('cancelar', [
            'batch_id' => $batch->id,
            'estado_actual' => $batch->estado,
        ]);

        $etapaAtual = 'iniciar_transacao_cancelamento';

        try {
            $resultado = DB::transaction(function () use (
                $batch,
                &$etapaAtual
            ): ImportBatch {
                $etapaAtual = 'bloquear_batch';

                $this->definirEtapa($etapaAtual, [
                    'batch_id' => $batch->id,
                ]);

                $lote = ImportBatch::query()
                    ->whereKey($batch->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->logInfo('LOTE BLOQUEADO PARA CANCELAMENTO', [
                    'batch_id' => $lote->id,
                    'estado' => $lote->estado,
                ]);

                $etapaAtual = 'validar_estado_cancelamento';

                if ($lote->estado !== 'PREVIA') {
                    throw ValidationException::withMessages([
                        'batch' => 'Apenas lotes em pré-visualização podem ser cancelados.',
                    ]);
                }

                $etapaAtual = 'actualizar_estado_cancelamento';

                $lote->update([
                    'estado' => 'CANCELADO',
                    'cancelado_em' => now(),
                ]);

                $this->logInfo('LOTE CANCELADO', [
                    'batch_id' => $lote->id,
                    'estado' => $lote->estado,
                    'cancelado_em' => $lote->cancelado_em,
                ]);

                $etapaAtual = 'carregar_batch_cancelado';

                return $lote->fresh();
            });

            $this->concluirLog([
                'batch_id' => $resultado->id,
                'estado' => $resultado->estado,
            ]);

            return $resultado;
        } catch (Throwable $e) {
            $this->etapa = $etapaAtual;

            $this->registarExcecao(
                $e,
                'FALHA AO CANCELAR LOTE HISTÓRICO'
            );

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Matrículas
    |--------------------------------------------------------------------------
    */

    /**
     * Obtém matrículas da turma e ano lectivo.
     *
     * Não filtra por activo: uma pauta histórica pode referir
     * matrículas que já não estão activas.
     *
     * @return array<string, list<array{
     *     aluno_id: string,
     *     turma_aluno_id: string,
     *     nome: string
     * }>>
     */
    private function obterMatriculas(
        string $turmaId,
        string $anoLectivoId
    ): array {
        $this->logInfo('A CONSULTAR MATRÍCULAS', [
            'turma_id' => $turmaId,
            'ano_lectivo_id' => $anoLectivoId,
        ]);

        $inicio = microtime(true);

        $matriculas = DB::table('turma_aluno as ta')
            ->join('alunos as a', 'a.id', '=', 'ta.aluno_id')
            ->join('inscricoes as i', 'i.id', '=', 'a.inscricao_id')
            ->join('candidatos as c', 'c.id', '=', 'i.candidato_id')
            ->where('ta.turma_id', $turmaId)
            ->where('ta.ano_lectivo_id', $anoLectivoId)
            ->whereNull('a.deleted_at')
            ->whereNull('c.deleted_at')
            ->select([
                'ta.id as turma_aluno_id',
                'a.id as aluno_id',
                'c.nome as nome',
            ])
            ->get();

        $this->logInfo('CONSULTA DE MATRÍCULAS CONCLUÍDA', [
            'registos_devolvidos' => $matriculas->count(),
            'duracao_segundos' => round(
                microtime(true) - $inicio,
                4
            ),
        ]);

        $resultado = [];
        $matriculasAdicionadas = [];

        foreach ($matriculas as $matricula) {
            $idMatricula = (string) $matricula->turma_aluno_id;

            if (isset($matriculasAdicionadas[$idMatricula])) {
                $this->logWarning('MATRÍCULA REPETIDA NA CONSULTA', [
                    'turma_aluno_id' => $idMatricula,
                    'aluno_id' => $matricula->aluno_id,
                ]);

                continue;
            }

            $matriculasAdicionadas[$idMatricula] = true;

            $chave = $this->normalizarTexto($matricula->nome);

            if ($chave === '') {
                $this->logWarning('MATRÍCULA COM NOME VAZIO', [
                    'turma_aluno_id' => $idMatricula,
                    'aluno_id' => $matricula->aluno_id,
                ]);

                continue;
            }

            $resultado[$chave][] = [
                'aluno_id' => (string) $matricula->aluno_id,
                'turma_aluno_id' => $idMatricula,
                'nome' => (string) $matricula->nome,
            ];
        }

        $this->logInfo('ÍNDICE DE MATRÍCULAS CONSTRUÍDO', [
            'total_matriculas' => count($matriculasAdicionadas),
            'total_nomes' => count($resultado),
            'total_grupos_ambiguos' => count(array_filter(
                $resultado,
                static fn(array $grupo): bool => count($grupo) > 1
            )),
        ]);

        return $resultado;
    }

    /*
    |--------------------------------------------------------------------------
    | Resolução de alunos
    |--------------------------------------------------------------------------
    */

    /**
     * Correspondência exacta após normalização.
     * Não utiliza fuzzy matching.
     */
    private function resolverAluno(
        string $nome,
        array $matriculas
    ): array {
        $chave = $this->normalizarTexto($nome);
        $correspondencias = $matriculas[$chave] ?? [];

        if ($chave === '' || count($correspondencias) === 0) {
            $this->logDebug('ALUNO NÃO ENCONTRADO', [
                'nome_original' => $nome,
                'nome_normalizado' => $chave,
            ]);

            return [
                'estado' => 'NAO_ENCONTRADO',
                'aluno_id' => null,
                'turma_aluno_id' => null,
                'motivos' => [
                    'MATRICULA_NAO_ENCONTRADA_NA_TURMA_E_ANO',
                ],
            ];
        }

        if (count($correspondencias) > 1) {
            $this->logWarning('ALUNO COM CORRESPONDÊNCIA AMBÍGUA', [
                'nome_original' => $nome,
                'nome_normalizado' => $chave,
                'total_correspondencias' => count($correspondencias),
                'correspondencias' => $correspondencias,
            ]);

            return [
                'estado' => 'AMBIGUO',
                'aluno_id' => null,
                'turma_aluno_id' => null,
                'motivos' => [
                    'MAIS_DE_UMA_MATRICULA_COM_O_MESMO_NOME',
                ],
            ];
        }

        $this->logDebug('ALUNO RESOLVIDO', [
            'nome_original' => $nome,
            'aluno_id' => $correspondencias[0]['aluno_id'],
            'turma_aluno_id' => $correspondencias[0]['turma_aluno_id'],
        ]);

        return [
            'estado' => 'RESOLVIDO',
            'aluno_id' => $correspondencias[0]['aluno_id'],
            'turma_aluno_id' => $correspondencias[0]['turma_aluno_id'],
            'motivos' => [],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Catálogo de disciplinas
    |--------------------------------------------------------------------------
    */


    /**
     * Indexa o catálogo por nome e sigla normalizados.
     * Entradas duplicadas ficam indisponíveis para resolução automática.
     *
     * @return array<string, string>
     */
    private function obterDisciplinasCatalogo(): array
    {
        $this->logInfo('A CONSULTAR CATÁLOGO DE DISCIPLINAS');

        $inicio = microtime(true);

        $disciplinas = Disciplina::query()->get([
            'id',
            'nome',
            'sigla',
        ]);

        $this->logInfo('REGISTOS DO CATÁLOGO CARREGADOS', [
            'total_registos' => $disciplinas->count(),
            'duracao_segundos' => round(
                microtime(true) - $inicio,
                4
            ),
            'model' => Disciplina::class,
            'table' => (new Disciplina())->getTable(),
            'connection' => (new Disciplina())->getConnectionName(),
        ]);

        $indice = [];

        foreach ($disciplinas as $disciplina) {
            $id = (string) $disciplina->id;

            $designacoes = array_unique(array_filter([
                $this->normalizarTexto($disciplina->nome),
                $this->normalizarTexto($disciplina->sigla),
            ]));

            foreach ($designacoes as $chave) {
                if (! array_key_exists($chave, $indice)) {
                    $indice[$chave] = $id;

                    continue;
                }

                // A mesma designação aponta para disciplinas diferentes.
                if ($indice[$chave] !== $id) {
                    $indice[$chave] = null;

                    $this->logWarning(
                        'DESIGNAÇÃO DE DISCIPLINA AMBÍGUA NO CATÁLOGO',
                        [
                            'chave_normalizada' => $chave,
                            'disciplina_id' => $id,
                        ]
                    );
                }
            }
        }

        $resultado = array_filter(
            $indice,
            static fn($id): bool => is_string($id)
        );

        $this->logInfo('CATÁLOGO INDEXADO', [
            'designacoes_indexadas' => count($resultado),
            'designacoes_ambiguas' => count($indice) - count($resultado),
        ]);

        return $resultado;
    }


    /*
    |--------------------------------------------------------------------------
    | Resolução manual de linha
    |--------------------------------------------------------------------------
    */

    public function resolverLinha(
        ImportRow $row,
        array $dados
    ): ImportRow {
        $this->iniciarLog('resolver_linha', [
            'import_row_id' => $row->id,
            'batch_id' => $row->import_batch_id,
            'dados_recebidos' => array_keys($dados),
        ]);

        try {
            return DB::transaction(function () use ($row, $dados): ImportRow {
                $linha = ImportRow::query()
                    ->whereKey($row->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $batch = $linha->batch()
                    ->lockForUpdate()
                    ->first();

                if (! $batch) {
                    throw new RuntimeException(
                        'Não foi possível localizar o lote da linha.'
                    );
                }

                if ($batch->estado !== 'PREVIA') {
                    throw new RuntimeException(
                        'Só é possível resolver linhas em prévia.'
                    );
                }

                $batchAluno = $linha->batchAluno()
                    ->lockForUpdate()
                    ->first();

                if (! $batchAluno || $batchAluno->import_batch_id !== $batch->id) {
                    throw new RuntimeException(
                        'Não foi possível localizar o aluno associado à linha.'
                    );
                }

                /*
                 * RESOLUÇÃO DO ALUNO E DA MATRÍCULA
                 *
                 * A identidade do aluno pertence a ImportBatchAluno,
                 * nunca a ImportRow.
                 */
                if (array_key_exists('aluno_id', $dados)) {
                    $alunoId = $dados['aluno_id'];
                    $turmaAlunoId = $dados['turma_aluno_id'] ?? null;

                    if (! $alunoId || ! $turmaAlunoId) {
                        throw ValidationException::withMessages([
                            'turma_aluno_id' => 'Seleccione a matrícula do aluno.',
                        ]);
                    }

                    $matricula = \App\Models\Tenant\TurmaAluno::query()
                        ->whereKey($turmaAlunoId)
                        ->where('aluno_id', $alunoId)
                        ->where('turma_id', $batch->turma_id)
                        ->where('ano_lectivo_id', $batch->ano_lectivo_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $matricula) {
                        throw ValidationException::withMessages([
                            'turma_aluno_id' => 'A matrícula seleccionada não pertence ao aluno, à turma e ao ano lectivo deste lote.',
                        ]);
                    }

                    $motivosAluno = $batchAluno->motivos_json ?? [];

                    $motivosAluno = array_values(array_filter(
                        $motivosAluno,
                        fn($motivo) => ! in_array(
                            $motivo,
                            [
                                'MATRICULA_NAO_ENCONTRADA_NA_TURMA_E_ANO',
                                'MAIS_DE_UMA_MATRICULA_COM_O_MESMO_NOME',
                            ],
                            true
                        )
                    ));

                    $batchAluno->update([
                        'aluno_id' => $alunoId,
                        'turma_aluno_id' => $matricula->id,
                        'estado_resolucao' => 'RESOLVIDO',
                        'motivos_json' => $motivosAluno,
                    ]);
                }

                /*
                 * RESOLUÇÃO DA DISCIPLINA
                 *
                 * A disciplina é validada contra a turma do lote.
                 */
                if (array_key_exists('disciplina_id', $dados)) {
                    $disciplinaId = $dados['disciplina_id'];

                    if (! $disciplinaId) {
                        throw ValidationException::withMessages([
                            'disciplina_id' => 'Seleccione uma disciplina válida.',
                        ]);
                    }

                    $disciplinaElegivel = DB::table('turma_disciplina_professor as tdp')
                        ->join(
                            'classe_turno_disciplina as ctd',
                            'ctd.id',
                            '=',
                            'tdp.classe_turno_disciplina_id'
                        )
                        ->where('tdp.turma_id', $batch->turma_id)
                        ->where('ctd.disciplina_id', $disciplinaId)
                        ->exists();

                    if (! $disciplinaElegivel) {
                        throw ValidationException::withMessages([
                            'disciplina_id' => 'A disciplina seleccionada não está associada à turma deste lote.',
                        ]);
                    }

                    $linha->update([
                        'disciplina_id' => $disciplinaId,
                        'disciplina_estado' => 'RESOLVIDA',
                    ]);
                }

                /*
                 * REPROCESSAR ESTADOS E MOTIVOS DAS LINHAS DO ALUNO
                 *
                 * Só são removidos motivos cuja causa foi efectivamente
                 * resolvida. Avisos documentais e motivos EEF permanecem.
                 */
                $linhasAluno = $batchAluno->rows()
                    ->lockForUpdate()
                    ->get();

                $motivosAlunoResolucao = [
                    'MATRICULA_NAO_ENCONTRADA_NA_TURMA_E_ANO',
                    'MAIS_DE_UMA_MATRICULA_COM_O_MESMO_NOME',
                ];

                foreach ($linhasAluno as $linhaAluno) {
                    $motivos = $linhaAluno->motivos_json ?? [];

                    if ($batchAluno->estado_resolucao === 'RESOLVIDO') {
                        $motivos = array_values(array_filter(
                            $motivos,
                            fn($motivo) => ! in_array(
                                $motivo,
                                $motivosAlunoResolucao,
                                true
                            )
                        ));
                    }

                    if ($linhaAluno->disciplina_estado === 'RESOLVIDA') {
                        $motivos = array_values(array_filter(
                            $motivos,
                            fn($motivo) => $motivo !== 'DISCIPLINA_NAO_RESOLVIDA'
                        ));
                    }

                    $alunoResolvido = $batchAluno->estado_resolucao === 'RESOLVIDO';
                    $disciplinaResolvida = $linhaAluno->disciplina_estado === 'RESOLVIDA';

                    $estado = ! $alunoResolvido || ! $disciplinaResolvida
                        ? 'ERRO'
                        : (count($motivos) > 0 ? 'AVISO' : 'OK');

                    $linhaAluno->update([
                        'estado' => $estado,
                        'motivos_json' => $motivos,
                    ]);
                }

                /*
                 * ACTUALIZAR CONTADORES SEM PERDER METADADOS DOCUMENTAIS.
                 */
                $alunos = $batch->alunos()->get();

                $contadores = $batch->contadores ?? [];

                $contadores['alunos_resolvidos'] = $alunos
                    ->where('estado_resolucao', 'RESOLVIDO')
                    ->count();

                $contadores['alunos_ambiguos'] = $alunos
                    ->where('estado_resolucao', 'AMBIGUO')
                    ->count();

                $contadores['alunos_pendentes'] = $alunos
                    ->whereNotIn('estado_resolucao', ['RESOLVIDO', 'AMBIGUO'])
                    ->count();

                $contadores['linhas_criadas'] = $batch->rows()->count();

                $contadores['disciplinas_processadas'] = $contadores['linhas_criadas'];

                if (
                    array_key_exists('disciplina_id', $dados)
                    && $linha->disciplina_estado === 'RESOLVIDA'
                ) {
                    $dadosOrigem = $linha->dados_origem_json ?? [];
                    $chaveResolvida = $dadosOrigem['disciplina_chave'] ?? null;

                    if (is_string($chaveResolvida)) {
                        $existemLinhasPendentes = $batch->rows()
                            ->get(['disciplina_estado', 'dados_origem_json'])
                            ->contains(function ($outraLinha) use ($chaveResolvida) {
                                $origem = $outraLinha->dados_origem_json ?? [];

                                return $outraLinha->disciplina_estado !== 'RESOLVIDA'
                                    && ($origem['disciplina_chave'] ?? null) === $chaveResolvida;
                            });

                        if (! $existemLinhasPendentes) {
                            $contadores['disciplinas_nao_resolvidas'] = array_values(
                                array_filter(
                                    $contadores['disciplinas_nao_resolvidas'] ?? [],
                                    fn($item) => ($item['chave'] ?? null) !== $chaveResolvida
                                )
                            );
                        }
                    }
                }

                $batch->update([
                    'contadores' => $contadores,
                ]);

                $resultado = $linha->refresh();

                $this->logInfo('RESOLUÇÃO MANUAL CONCLUÍDA', [
                    'import_row_id' => $resultado->id,
                    'batch_aluno_id' => $batchAluno->id,
                    'aluno_estado' => $batchAluno->fresh()->estado_resolucao,
                    'disciplina_estado' => $resultado->disciplina_estado,
                    'estado_linha' => $resultado->estado,
                ]);

                $this->concluirLog([
                    'import_row_id' => $resultado->id,
                    'estado' => $resultado->estado,
                ]);

                return $resultado;
            });
        } catch (Throwable $e) {
            $this->registarExcecao(
                $e,
                'FALHA AO RESOLVER LINHA DE IMPORTAÇÃO'
            );

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Normalização e conversão de valores
    |--------------------------------------------------------------------------
    */

    private function normalizarTexto(?string $texto): string
    {
        if ($texto === null) {
            return '';
        }

        $texto = Str::ascii($texto);
        $texto = mb_strtoupper($texto);
        $texto = preg_replace('/[^A-Z0-9]+/', ' ', $texto) ?? '';

        return trim(preg_replace('/\s+/', ' ', $texto) ?? '');
    }

    /**
     * Extrai o valor do formato do PautaFinalReader.
     */
    private function valorCampo(mixed $campo): mixed
    {
        if (is_array($campo) && array_key_exists('valor', $campo)) {
            return $campo['valor'];
        }

        return $campo;
    }

    private function formulaCampo(mixed $campo): ?string
    {
        if (! is_array($campo)) {
            return null;
        }

        $formula = $campo['formula'] ?? null;

        return is_string($formula) && trim($formula) !== ''
            ? $formula
            : null;
    }

    /**
     * Converte notas numéricas para inteiros.
     * Arredonda metade para cima e preserva valores nulos.
     */
    private function notaInteira(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_string($valor)) {
            $valor = trim($valor);

            if ($valor === '') {
                return null;
            }
        }

        if (! is_numeric($valor)) {
            return null;
        }

        return (int) round((float) $valor, 0, PHP_ROUND_HALF_UP);
    }

    /**
     * Converte somente valores numéricos.
     * Zero é válido; EEF permanece no campo textual de estado.
     */
    private function decimalCampo(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_string($valor)) {
            $valor = trim($valor);

            if ($valor === '') {
                return null;
            }
        }

        if (! is_numeric($valor)) {
            return null;
        }

        return number_format((float) $valor, 2, '.', '');
    }

    private function estadoCampo(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_numeric($valor)) {
            return null;
        }

        $estado = mb_strtoupper(trim((string) $valor));

        return $estado !== '' ? $estado : null;
    }

    private function textoCampo(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $texto = trim((string) $valor);

        return $texto !== '' ? $texto : null;
    }

    private function numeroInteiro(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return is_numeric($valor) ? (int) $valor : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Motivos de validação
    |--------------------------------------------------------------------------
    */
    /**
     * Obtém as disciplinas esperadas pelo lote.
     *
     * Lotes antigos não possuem disciplinas_chaves e utilizam
     * temporariamente a lista histórica original.
     */
    private function obterDisciplinasEsperadasDoLote(
        ImportBatch $batch
    ): array {
        $contadores = $batch->contadores ?? [];

        $disciplinas = $contadores['disciplinas_chaves']
            ?? self::DISCIPLINAS;

        if (
            ! is_array($disciplinas)
            || $disciplinas === []
        ) {
            throw ValidationException::withMessages([
                'disciplinas' => 'O lote não contém uma definição válida das disciplinas esperadas.',
            ]);
        }

        foreach ($disciplinas as $disciplina) {
            if (
                ! is_string($disciplina)
                || trim($disciplina) === ''
            ) {
                throw ValidationException::withMessages([
                    'disciplinas' => 'A definição de disciplinas do lote contém chaves inválidas.',
                ]);
            }
        }

        if (count(array_unique($disciplinas)) !== count($disciplinas)) {
            throw ValidationException::withMessages([
                'disciplinas' => 'A definição de disciplinas do lote contém chaves repetidas.',
            ]);
        }

        return array_values($disciplinas);
    }
    private function motivosDaLinha(
        array $resolucao,
        string $disciplinaEstado,
        array $estados
    ): array {
        $motivos = $resolucao['motivos'];

        if ($disciplinaEstado !== 'RESOLVIDA') {
            $motivos[] = 'DISCIPLINA_NAO_RESOLVIDA';
        }

        foreach ($estados as $campo => $estado) {
            if ($estado === 'EEF') {
                $motivos[] = 'EEF_PRESERVADO_EM_' . strtoupper($campo);
            }
        }

        return array_values(array_unique($motivos));
    }

    private function registarDisciplinaNaoResolvida(
        array &$contadores,
        string $chave,
        ?string $nome,
        string $motivo
    ): void {
        $identificador = $chave . '|' . ($nome ?? '') . '|' . $motivo;

        foreach ($contadores['disciplinas_nao_resolvidas'] as $item) {
            $existente = ($item['chave'] ?? '')
                . '|'
                . ($item['nome'] ?? '')
                . '|'
                . ($item['motivo'] ?? '');

            if ($existente === $identificador) {
                return;
            }
        }

        $registo = [
            'chave' => $chave,
            'motivo' => $motivo,
        ];

        if ($nome !== null) {
            $registo['nome'] = $nome;
        }

        $contadores['disciplinas_nao_resolvidas'][] = $registo;

        $this->logWarning('DISCIPLINA REGISTADA COMO NÃO RESOLVIDA', [
            'chave' => $chave,
            'nome' => $nome,
            'motivo' => $motivo,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Validações de ficheiro e pauta
    |--------------------------------------------------------------------------
    */

    private function validarFicheiro(string $filePath): void
    {
        $this->logDebug('A VALIDAR FICHEIRO', [
            'file_path' => $filePath,
        ]);

        if (! is_file($filePath) || ! is_readable($filePath)) {
            $this->logError('FICHEIRO INEXISTENTE OU SEM LEITURA', [
                'file_path' => $filePath,
                'is_file' => is_file($filePath),
                'is_readable' => is_readable($filePath),
            ]);

            throw new RuntimeException(
                'O ficheiro da pauta não existe ou não pode ser lido.'
            );
        }

        $this->logDebug('FICHEIRO EXISTENTE E LEGÍVEL', [
            'file_path' => $filePath,
            'tamanho_bytes' => filesize($filePath),
        ]);
    }

    /**
     * Validação defensiva da estrutura devolvida pelo reader.
     */
    private function validarPauta(array $pauta): void
    {
        $this->logDebug('A VALIDAR ESTRUTURA DEVOLVIDA PELO READER', [
            'folha_origem' => $pauta['folha_origem'] ?? null,
            'classificacao_folha' => $pauta['classificacao_folha'] ?? null,
            'total_alunos' => count($pauta['alunos'] ?? []),
            'total_disciplinas' => count($pauta['disciplinas'] ?? []),
        ]);

        if (
            ($pauta['classificacao_folha'] ?? null)
            !== 'CONSOLIDACAO_ANUAL_DETALHADA'
        ) {
            throw new RuntimeException(
                'A importação histórica exige uma consolidação anual detalhada.'
            );
        }

        if (
            ! isset($pauta['alunos'])
            || ! is_array($pauta['alunos'])
            || $pauta['alunos'] === []
        ) {
            throw new RuntimeException(
                'A pauta FINAL não contém alunos reconhecíveis.'
            );
        }

        if (
            ! isset($pauta['disciplinas'])
            || ! is_array($pauta['disciplinas'])
            || $pauta['disciplinas'] === []
        ) {
            throw new RuntimeException(
                'O mapa de disciplinas da pauta FINAL é inválido ou está vazio.'
            );
        }

        foreach ($pauta['disciplinas'] as $chave => $definicao) {
            if (
                ! is_string($chave)
                || trim($chave) === ''
                || ! is_array($definicao)
            ) {
                $this->logError('DEFINIÇÃO DE DISCIPLINA INVÁLIDA', [
                    'chave_disciplina' => $chave,
                    'tipo_definicao' => get_debug_type($definicao),
                ]);

                throw new RuntimeException(
                    'A pauta FINAL contém uma definição de disciplina inválida.'
                );
            }
        }

        foreach ($pauta['alunos'] as $indice => $aluno) {
            if (! is_array($aluno)) {
                throw new RuntimeException(
                    "O registo de aluno na posição {$indice} é inválido."
                );
            }

            if (
                ! array_key_exists('linha_origem', $aluno)
                || ! is_numeric($aluno['linha_origem'])
            ) {
                throw new RuntimeException(
                    "O aluno na posição {$indice} não possui uma linha de origem válida."
                );
            }

            if (
                ! isset($aluno['disciplinas'])
                || ! is_array($aluno['disciplinas'])
            ) {
                throw new RuntimeException(
                    "O aluno na posição {$indice} não possui o mapa de disciplinas."
                );
            }
        }

        $this->logInfo('VALIDAÇÃO DA ESTRUTURA DA PAUTA CONCLUÍDA', [
            'folha_origem' => $pauta['folha_origem'],
            'classificacao_folha' => $pauta['classificacao_folha'],
            'total_alunos' => count($pauta['alunos']),
            'total_disciplinas' => count($pauta['disciplinas']),
        ]);
    }
}
