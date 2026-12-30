<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\ImportBatch;
use App\Models\Tenant\ImportRow;
use App\Models\Tenant\Turma;
use App\Models\Tenant\User;
use App\Models\Central\AnoLectivo;
use Illuminate\Validation\Rule;
use App\Services\Tenant\Historico\ImportarHistoricoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ImportarHistoricoController extends Controller
{
    private const LOG_CHANNEL = 'historico_importacao';

    public function __construct(
        private readonly ImportarHistoricoService $service,
    ) {}


public function indexPage(Request $request): \Inertia\Response
{
    $turmaId = $request->query('turma_id');
    $anoLectivoId = $request->query('ano_lectivo_id');

    if (! $turmaId) {
        abort(422, 'O parâmetro turma_id é obrigatório.');
    }

    $turma = Turma::query()
        ->with([
            'cursoClasseTurno.cursoClasse.cursoTutelado',
            'cursoClasseTurno.turno',
        ])
        ->findOrFail($turmaId);

    $this->authorize('manageHistorico', $turma);

    $anoLectivo = $anoLectivoId
        ? AnoLectivo::findOrFail($anoLectivoId)
        : AnoLectivo::query()->orderByDesc('nome')->firstOrFail();

    return \Inertia\Inertia::render('tenant/preencher-historico/importar-historico-page', [
        'turma'      => $turma,
        'anoLectivo' => [
            'id'   => $anoLectivo->id,
            'nome' => $anoLectivo->nome,
        ],
    ]);
}

    /**
     * Prepara um lote de importação a partir da pauta.
     *
     * Apenas cria a pré-visualização.
     * Não grava históricos oficiais.
     */
    public function preparar(Request $request): JsonResponse
    {
        $requestId = (string) Str::uuid();
        $etapa = 'inicio';

        $contextoLog = [
            'request_id' => $requestId,
            'endpoint' => 'historico.importar.preparar',
            'metodo' => $request->method(),
            'url' => $request->fullUrl(),
            'path' => $request->path(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'tenant' => tenant('id'),
        ];

        try {
            $this->logInfo(
                '[IMPORTACAO] Pedido recebido no controller.',
                $contextoLog
            );

            /*
             * 1. Validar pedido
             */
            $etapa = 'validacao_request';

            $this->logInfo(
                '[IMPORTACAO] A iniciar validação do pedido.',
                $contextoLog
            );

            $validated = $request->validate([
                'ficheiro' => [
                    'required',
                    'file',
                    'mimes:xls,xlsx',
                    'max:20480',
                ],
                'turma_id' => [
                    'required',
                    'uuid',
                    'exists:turmas,id',
                ],
                'ano_lectivo_id' => [
                    'required',
                    'uuid',
                    Rule::exists(
                        (new AnoLectivo())->getConnectionName() . '.ano_lectivos',
                        'id'
                    ),
                ],
                'modo' => [
                    'nullable',
                    'string',
                ],
            ]);

            $contextoLog = array_merge($contextoLog, [
                'turma_id' => $validated['turma_id'],
                'ano_lectivo_id' => $validated['ano_lectivo_id'],
                'modo' => $validated['modo'] ?? null,
            ]);

            $this->logInfo(
                '[IMPORTACAO] Validação do pedido concluída.',
                $contextoLog
            );

            /*
             * 2. Localizar turma
             */
            $etapa = 'localizar_turma';

            $this->logDebug(
                '[IMPORTACAO] A localizar turma.',
                $contextoLog
            );

            $turma = Turma::findOrFail($validated['turma_id']);

            $this->logInfo(
                '[IMPORTACAO] Turma localizada.',
                array_merge($contextoLog, [
                    'turma_id' => $turma->getKey(),
                ])
            );

            /*
             * 3. Autorizar operação
             */
            $etapa = 'autorizacao';

            $this->logDebug(
                '[IMPORTACAO] A verificar autorização.',
                $contextoLog
            );
             $user = request()->user();
Log::channel('historico_importacao')->info(
    '[IMPORTACAO] Diagnóstico de autorização.',
    [
        'user_id' => $user?->getKey(),
        'user_class' => $user ? get_class($user) : null,
        'roles' => $user?->getRoleNames()->toArray(),
        'has_permission' => $user?->can('historico.manage'),
        'is_super_admin' => $user?->isSuperAdmin(),
        'instituicao_id' => $user?->instituicao_id,
        'is_aluno' => $user?->aluno()->exists(),
        'turma_id' => $turma->getKey(),
    ]
);

            $this->authorize('manageHistorico', $turma);
           


            $this->logInfo(
                '[IMPORTACAO] Autorização concedida.',
                $contextoLog
            );

            /*
             * 4. Validar ficheiro
             */
            $etapa = 'validar_ficheiro';

            $ficheiro = $request->file('ficheiro');

            if (! $ficheiro instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'ficheiro' => 'O ficheiro enviado é inválido.',
                ]);
            }

            $caminho = $ficheiro->getRealPath();

            if (! is_string($caminho) || $caminho === '') {
                throw ValidationException::withMessages([
                    'ficheiro' => 'Não foi possível aceder ao ficheiro enviado.',
                ]);
            }

            $contextoLog = array_merge($contextoLog, [
                'ficheiro_nome' => $ficheiro->getClientOriginalName(),
                'ficheiro_extensao' => $ficheiro->getClientOriginalExtension(),
                'ficheiro_mime' => $ficheiro->getMimeType(),
                'ficheiro_tamanho' => $ficheiro->getSize(),
                'ficheiro_temporario_existe' => is_file($caminho),
                'ficheiro_temporario_legivel' => is_readable($caminho),
            ]);

            $this->logInfo(
                '[IMPORTACAO] Ficheiro recebido e acessível.',
                $contextoLog
            );

            /*
             * 5. Identificar utilizador
             */
            $etapa = 'validar_utilizador';

            $utilizador = $request->user();

            if (! $utilizador instanceof User) {
                abort(
                    Response::HTTP_UNAUTHORIZED,
                    'É necessário estar autenticado.'
                );
            }

            $contextoLog['user_id'] = $utilizador->getKey();

            $this->logInfo(
                '[IMPORTACAO] Utilizador autenticado.',
                $contextoLog
            );

            /*
             * 6. Executar serviço
             */
            $etapa = 'executar_service_preparar';

            $this->logInfo(
                '[IMPORTACAO] A iniciar ImportarHistoricoService::preparar.',
                $contextoLog
            );

            $inicioService = microtime(true);

            $batch = $this->service->preparar(
                contexto: [
                    'turma_id' => $validated['turma_id'],
                    'ano_lectivo_id' => $validated['ano_lectivo_id'],
                    'modo' => $validated['modo'] ?? null,
                ],
                filePath: $caminho,
                ficheiroNome: $ficheiro->getClientOriginalName(),
                user: $utilizador,
            );

            $duracaoService = round(
                microtime(true) - $inicioService,
                3
            );

            $contextoLog = array_merge($contextoLog, [
                'batch_id' => $batch->id,
                'batch_estado' => $batch->estado,
                'duracao_service_segundos' => $duracaoService,
            ]);

            $this->logInfo(
                '[IMPORTACAO] Serviço terminou com sucesso.',
                $contextoLog
            );

            /*
             * 7. Carregar dados da resposta
             */
            $etapa = 'carregar_resposta';

            $this->logDebug(
                '[IMPORTACAO] A carregar alunos do lote.',
                $contextoLog
            );

            $alunos = $batch->alunos;

            $this->logDebug(
                '[IMPORTACAO] A carregar linhas do lote.',
                $contextoLog
            );

            $linhas = $batch->rows()
                ->orderBy('linha_origem')
                ->orderBy('disciplina_lida')
                ->get();

            $contextoLog = array_merge($contextoLog, [
                'total_alunos' => $alunos->count(),
                'total_linhas' => $linhas->count(),
            ]);

            $this->logInfo(
                '[IMPORTACAO] Preparação concluída com sucesso.',
                $contextoLog
            );

            return response()->json([
                'success' => true,
                'message' => 'Pré-visualização da importação criada com sucesso.',
                'request_id' => $requestId,
                'batch' => $this->dadosBatch($batch),
                'alunos' => $alunos,
                'linhas' => $linhas,
            ], Response::HTTP_CREATED)->header(
                'X-Request-ID',
                $requestId
            );
        } catch (Throwable $e) {
            $this->logError(
                '[IMPORTACAO] Falha durante a preparação.',
                array_merge($contextoLog, [
                    'etapa' => $etapa,
                    'exception' => get_class($e),
                    'mensagem' => $e->getMessage(),
                    'codigo' => $e->getCode(),
                    'ficheiro_php' => $e->getFile(),
                    'linha_php' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ])
            );

            throw $e;
        }
    }


public function previa(ImportBatch $batch): JsonResponse
{
    $contexto = $this->contextoBatch($batch, 'previa');

    $this->logInfo(
        '[IMPORTACAO] Consulta de pré-visualização iniciada.',
        $contexto
    );

    try {
        $this->autorizarTurmaDoBatch($batch);

        $batch->load(['alunos']);

        $linhas = $batch->rows()
            ->with([
                'batchAluno:id,import_batch_id,aluno_id,turma_aluno_id,nome_original,estado_resolucao,motivos_json',
            ])
            ->orderBy('linha_origem')
            ->orderBy('disciplina_lida')
            ->get();

        $this->logInfo(
            '[IMPORTACAO] Pré-visualização consultada.',
            array_merge($contexto, [
                'total_alunos' => $batch->alunos->count(),
                'total_linhas' => $linhas->count(),
                'linhas_com_batch_aluno' => $linhas
                    ->filter(fn ($linha) => $linha->batchAluno !== null)
                    ->count(),
                'linhas_sem_batch_aluno' => $linhas
                    ->filter(fn ($linha) => $linha->batchAluno === null)
                    ->count(),
            ])
        );

        return response()->json([
            'success' => true,
            'batch' => $this->dadosBatch($batch),
            'alunos' => $batch->alunos,
            'linhas' => $linhas,
        ]);
    } catch (Throwable $e) {
        $this->registarFalha($e, 'previa', $contexto);

        throw $e;
    }
}


    public function confirmar(ImportBatch $batch): JsonResponse
    {
        $contexto = $this->contextoBatch($batch, 'confirmar');

        $this->logInfo('[IMPORTACAO] Confirmação de lote iniciada.', $contexto);

        try {
            $this->autorizarTurmaDoBatch($batch);

            $batch = $this->service->confirmar($batch);

            $this->logInfo(
                '[IMPORTACAO] Lote confirmado.',
                array_merge($contexto, [
                    'batch_estado' => $batch->estado,
                ])
            );

            return response()->json([
                'success' => true,
                'message' => 'Importação histórica confirmada com sucesso.',
                'batch' => $this->dadosBatch($batch),
                'alunos' => $batch->alunos,
                'linhas' => $batch->rows,
            ]);
        } catch (Throwable $e) {
            $this->registarFalha($e, 'confirmar', $contexto);
            throw $e;
        }
    }

    public function cancelar(ImportBatch $batch): JsonResponse
    {
        $contexto = $this->contextoBatch($batch, 'cancelar');

        $this->logInfo('[IMPORTACAO] Cancelamento de lote iniciado.', $contexto);

        try {
            $this->autorizarTurmaDoBatch($batch);

            $batch = $this->service->cancelar($batch);

            $this->logInfo(
                '[IMPORTACAO] Lote cancelado.',
                array_merge($contexto, [
                    'batch_estado' => $batch->estado,
                ])
            );

            return response()->json([
                'success' => true,
                'message' => 'Lote cancelado com sucesso.',
                'batch' => $this->dadosBatch($batch),
            ]);
        } catch (Throwable $e) {
            $this->registarFalha($e, 'cancelar', $contexto);
            throw $e;
        }
    }

    public function resolverLinha(
        Request $request,
        ImportRow $row
    ): JsonResponse {
        $contexto = [
            'request_id' => (string) Str::uuid(),
            'endpoint' => 'historico.importar.resolver_linha',
            'row_id' => $row->getKey(),
        ];

        $this->logInfo('[IMPORTACAO] Resolução de linha iniciada.', $contexto);

        try {
            $this->autorizarTurmaDaLinha($row);

            $validated = $request->validate([
                'aluno_id' => [
                    'nullable',
                    'required_with:turma_aluno_id',
                    'uuid',
                    'exists:alunos,id',
                ],
                'turma_aluno_id' => [
                    'nullable',
                    'required_with:aluno_id',
                    'uuid',
                    'exists:turma_aluno,id',
                ],
                'disciplina_id' => [
                    'nullable',
                    'uuid',
                    'exists:disciplinas,id',
                ],
            ]);

            if (
                array_key_exists('aluno_id', $validated)
                && $validated['aluno_id'] !== null
                && empty($validated['turma_aluno_id'])
            ) {
                throw ValidationException::withMessages([
                    'turma_aluno_id' => 'A selecção do aluno exige a selecção da matrícula.',
                ]);
            }

            $row = $this->service->resolverLinha($row, $validated);

            $this->logInfo(
                '[IMPORTACAO] Linha resolvida.',
                array_merge($contexto, [
                    'row_id' => $row->getKey(),
                    'estado' => $row->estado,
                ])
            );

            return response()->json([
                'success' => true,
                'row' => $row->load('batchAluno'),
            ]);
        } catch (Throwable $e) {
            $this->registarFalha($e, 'resolver_linha', $contexto);
            throw $e;
        }
    }

    public function relatorio(ImportBatch $batch): Response
    {
        $contexto = $this->contextoBatch($batch, 'relatorio');

        $this->logInfo('[IMPORTACAO] Geração de relatório iniciada.', $contexto);

        try {
            $this->autorizarTurmaDoBatch($batch);

            $rows = $batch->rows()
                ->whereIn('estado', ['ERRO', 'AVISO'])
                ->orderBy('folha_origem')
                ->orderBy('linha_origem')
                ->get();

            $csv = "folha;linha;aluno_lido;disciplina_lida;estado;motivos\n";

            foreach ($rows as $row) {
                $motivos = implode(' | ', $row->motivos_json ?? []);

                $csv .= implode(';', [
                    $row->folha_origem,
                    $row->linha_origem,
                    str_replace(';', ',', $row->aluno_nome_lido ?? ''),
                    str_replace(';', ',', $row->disciplina_lida ?? ''),
                    $row->estado,
                    str_replace(';', ',', $motivos),
                ]) . "\n";
            }

            $this->logInfo(
                '[IMPORTACAO] Relatório gerado.',
                array_merge($contexto, [
                    'total_linhas' => $rows->count(),
                ])
            );

            return response($csv, Response::HTTP_OK, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"relatorio-{$batch->id}.csv\"",
            ]);
        } catch (Throwable $e) {
            $this->registarFalha($e, 'relatorio', $contexto);
            throw $e;
        }
    }

    public function opcoesResolver(ImportRow $row): JsonResponse
    {
        $contexto = [
            'request_id' => (string) Str::uuid(),
            'endpoint' => 'historico.importar.opcoes_resolver',
            'row_id' => $row->getKey(),
        ];

        $this->logInfo('[IMPORTACAO] Consulta de opções iniciada.', $contexto);

        try {
            $this->autorizarTurmaDaLinha($row);

            $batch = $row->batch;
            $matriculas = \App\Models\Tenant\TurmaAluno::query()
                ->with('aluno:id,nome')
                ->where('turma_id', $batch->turma_id)
                ->where('ano_lectivo_id', $batch->ano_lectivo_id)
                ->orderBy('aluno_id')
                ->get([
                    'id',
                    'aluno_id',
                    'turma_id',
                    'ano_lectivo_id',
                ]);


            $alunos = Aluno::query()
                ->where('curso_tutelado_id', function ($query) use ($batch) {
                    $query->select('curso_tutelado_id')
                        ->from('turmas')
                        ->join(
                            'curso_classe_turno',
                            'turmas.curso_classe_turno_id',
                            '=',
                            'curso_classe_turno.id'
                        )
                        ->join(
                            'curso_classe',
                            'curso_classe.id',
                            '=',
                            'curso_classe_turno.curso_classe_id'
                        )
                        ->where('turmas.id', $batch->turma_id);
                })
                ->select('id', 'nome')
                ->orderBy('nome')
                ->get();

            $disciplinas = DB::table('turma_disciplina_professor as tdp')
                ->join(
                    'classe_turno_disciplina as ctd',
                    'ctd.id',
                    '=',
                    'tdp.classe_turno_disciplina_id'
                )
                ->join(
                    'disciplinas as d',
                    'd.id',
                    '=',
                    'ctd.disciplina_id'
                )
                ->where('tdp.turma_id', $batch->turma_id)
                ->select('d.id', 'd.nome')
                ->orderBy('d.nome')
                ->get();

            $this->logInfo(
                '[IMPORTACAO] Opções carregadas.',
                array_merge($contexto, [
                    'total_alunos' => $alunos->count(),
                    'total_disciplinas' => $disciplinas->count(),
                ])
            );

            return response()->json([
                'alunos' => $alunos,
                'matriculas' => $matriculas,
                'disciplinas' => $disciplinas,
            ]);
        } catch (Throwable $e) {
            $this->registarFalha($e, 'opcoes_resolver', $contexto);
            throw $e;
        }
    }

    private function autorizarTurmaDoBatch(ImportBatch $batch): void
    {
        $turma = $batch->turma;

        if (! $turma instanceof Turma) {
            abort(Response::HTTP_NOT_FOUND, 'A turma deste lote não foi encontrada.');
        }

                $user = request()->user();

Log::channel('historico_importacao')->info(
    '[IMPORTACAO] Diagnóstico de autorização.',
    [
        'user_id' => $user?->getKey(),
        'user_class' => $user ? get_class($user) : null,
        'roles' => $user?->getRoleNames()->toArray(),
        'has_permission' => $user?->can('historico.manage'),
        'is_super_admin' => $user?->isSuperAdmin(),
        'instituicao_id' => $user?->instituicao_id,
        'is_aluno' => $user?->aluno()->exists(),
        'turma_id' => $turma->getKey(),
    ]
);
        $this->authorize('manageHistorico', $turma);

    }

    private function autorizarTurmaDaLinha(ImportRow $row): void
    {
        $batch = $row->batch;

        if (! $batch instanceof ImportBatch) {
            abort(Response::HTTP_NOT_FOUND, 'O lote desta linha não foi encontrado.');
        }

        $this->autorizarTurmaDoBatch($batch);
    }

    private function dadosBatch(ImportBatch $batch): array
    {
        return [
            'id' => $batch->id,
            'ficheiro' => $batch->ficheiro_nome,
            'ficheiro_hash' => $batch->ficheiro_hash,
            'modo' => $batch->modo,
            'estado' => $batch->estado,
            'turma_id' => $batch->turma_id,
            'ano_lectivo_id' => $batch->ano_lectivo_id,
            'contadores' => $batch->contadores,
            'created_at' => $batch->created_at,
            'confirmado_em' => $batch->confirmado_em,
            'cancelado_em' => $batch->cancelado_em,
        ];
    }

    private function contextoBatch(
        ImportBatch $batch,
        string $operacao
    ): array {
        return [
            'request_id' => (string) Str::uuid(),
            'endpoint' => 'historico.importar.' . $operacao,
            'batch_id' => $batch->getKey(),
            'turma_id' => $batch->turma_id,
            'ano_lectivo_id' => $batch->ano_lectivo_id,
            'tenant' => tenant('id'),
        ];
    }

    private function registarFalha(
        Throwable $e,
        string $operacao,
        array $contexto = []
    ): void {
        $this->logError(
            '[IMPORTACAO] Falha na operação.',
            array_merge($contexto, [
                'operacao' => $operacao,
                'exception' => get_class($e),
                'mensagem' => $e->getMessage(),
                'codigo' => $e->getCode(),
                'ficheiro_php' => $e->getFile(),
                'linha_php' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ])
        );
    }

    private function logInfo(string $mensagem, array $contexto = []): void
    {
        Log::channel(self::LOG_CHANNEL)->info($mensagem, $contexto);
    }

    private function logDebug(string $mensagem, array $contexto = []): void
    {
        Log::channel(self::LOG_CHANNEL)->debug($mensagem, $contexto);
    }

    private function logError(string $mensagem, array $contexto = []): void
    {
        Log::channel(self::LOG_CHANNEL)->error($mensagem, $contexto);
    }
}
