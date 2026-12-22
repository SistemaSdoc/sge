<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\Pagamento\GerarRecibo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pagamento\StorePagamentoRequest;
use App\Http\Requests\Tenant\Pagamento\UpdatePagamentoRequest;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\ItemPagavel;
use App\Models\Tenant\Pagamento;
use App\Models\Tenant\PagamentoItem;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\Turma;
use App\Services\Tenant\PropinaNotificacaoService;
use App\Services\Tenant\TenantAuditLogger;
use App\Services\Tenant\VerificadorPropinaService;
use App\Traits\NotificaAluno;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PagamentoController extends Controller
{
    use NotificaAluno;

    public function __construct(
        private readonly VerificadorPropinaService $verificador,
        private readonly PropinaNotificacaoService $notificador,
        private readonly GerarRecibo $gerarRecibo,
    ) {}

    public function index(Request $request)
    {
        $instituicaoId = $request->user()->instituicao_id;

        Log::info('PagamentoController@index - início', [
            'user_id' => $request->user()->id,
            'instituicao_id' => $instituicaoId,
        ]);

        $pagamentos = Pagamento::query()
            ->where('instituicao_id', $instituicaoId)
            ->search($request->string('search')->toString())
            ->with(['aluno.user:id,nome,instituicao_id'])
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Pagamento $p) use ($request) {
                $classes = $p->itens()
                    ->with('itemPagavel.cursoClasse.classe')
                    ->get()
                    ->pluck('itemPagavel.cursoClasse.classe.nome')
                    ->filter()
                    ->unique()
                    ->implode(', ');

                $podeApagar = $request->user()->can('delete', $p);
                $aluno = $p->aluno;
                $nomeAluno = $aluno?->trashed()
                    ? 'Aluno removido'
                    : ($aluno?->user?->nome ?? 'Aluno removido');

                Log::debug('PagamentoController@index - verificação can.delete', [
                    'pagamento_id' => $p->id,
                    'user_id' => $request->user()->id,
                    'user_tem_permissao_pagamentos_delete' => $request->user()->can('pagamentos.delete'),
                    'user_instituicao_id' => $request->user()->instituicao_id,
                    'pagamento_aluno_instituicao_id' => $p->aluno?->user?->instituicao_id,
                    'instituicoes_batem' => $p->aluno?->user?->instituicao_id === $request->user()->instituicao_id,
                    'resultado_policy_delete' => $podeApagar,
                ]);

                return [
                    'id' => $p->id,
                    'aluno' => $nomeAluno,
                    'valor_total' => $p->valor_total,
                    'metodo' => $p->metodo,
                    'referencia' => $p->referencia,
                    'data_pagamento' => $p->data_pagamento->format('d/m/Y'),
                    'classes' => $classes ?: 'Geral',
                    'can' => [
                        'delete' => $podeApagar ?? true,
                    ],
                ];
            });

        Log::info('PagamentoController@index - total de pagamentos', ['total' => $pagamentos->total()]);

        $turmas = Turma::query()
            ->whereHas('cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso', function ($q) use ($instituicaoId) {
                $q->where('instituicao_id', $instituicaoId);
            })
            ->with(['cursoClasseTurno.cursoClasse.classe'])
            ->get()
            ->map(fn (Turma $t) => [
                'id' => $t->id,
                'nome' => $t->nome.' — '.($t->cursoClasseTurno?->cursoClasse?->classe?->nome ?? ''),
            ]);

        $statusFiltro = $request->input('status_propina'); // 'pagos' | 'nao_pagos' | 'pendentes'

        $alunosPorStatus = null;

        if ($statusFiltro) {
            $alunosPorStatus = $this->alunosAgrupadosPorStatus($request, $statusFiltro);
        }

        return Inertia::render('tenant/pagamentos/index', [
            'pagamentos' => $pagamentos,
            'filters' => $request->only('search'),
            'turmas' => $turmas,
            'can' => [
                'create' => Auth::guard('tenant')->user()->can('create', Pagamento::class),
            ],
            'filtros' => $request->only(['aluno_id', 'data_inicio', 'data_fim']),
            'statusFiltro' => $statusFiltro,
            'alunosPorStatus' => $alunosPorStatus,
        ]);
    }

    /**
     * Retorna alunos filtrados por status de propina (pagos/nao_pagos/pendentes),
     * agrupados por Classe -> Turma, considerando o ano lectivo activo.
     */
    private function alunosAgrupadosPorStatus(Request $request, string $status): array
    {
        $anoLectivoId = AnoLectivo::activo()?->id;

        $alunos = Aluno::whereIn('situacao', ['activo', 'finalista', 'reprovado'])
            ->doAnoLectivo($anoLectivoId)
            ->whereHas('user', fn ($q) => $q->where('instituicao_id', $request->user()->instituicao_id))
            ->with([
                // FIX: 'instituicao_id' precisa de ser seleccionado aqui.
                // Sem ele, $aluno->user->instituicao_id vinha null dentro do
                // VerificadorPropinaService, e a query de ItemPagavel
                // (where('instituicao_id', null)) nunca encontrava itens,
                // fazendo todos os alunos caírem como "em dia" por omissão.
                'user:id,nome,instituicao_id',
                'inscricao.candidato:id,nome',
                'inscricao.cursoClasseTurno.turno:id,nome',
                'inscricao.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso:id,nome',
                'turmas' => fn ($q) => $q->wherePivot('activo', true)
                    ->with('cursoClasseTurno.cursoClasse.classe:id,nome'),
            ])
            ->get()
            ->filter() // remove qualquer elemento nulo da colecção antes de continuar
            ->values();

        Log::debug('PagamentoController@alunosAgrupadosPorStatus - alunos carregados', [
            'status' => $status,
            'total_alunos' => $alunos->count(),
        ]);

        $filtrados = $alunos->filter(function (Aluno $aluno) use ($status) {
            $pendencias = $this->verificador->pendenciasDoAluno($aluno);
            $emDia = empty($pendencias);
            $mesesEmAtraso = count($pendencias);

            return match ($status) {
                'pagos' => $emDia,
                'nao_pagos' => ! $emDia,
                // "pendentes" = em atraso de 1 ou mais meses (mesma condição de nao_pagos,
                // mantido separado caso queiras diferenciar limiares no futuro)
                'pendentes' => ! $emDia && $mesesEmAtraso >= 1,
                default => true,
            };
        });

        Log::debug('PagamentoController@alunosAgrupadosPorStatus - alunos filtrados', [
            'status' => $status,
            'total_filtrados' => $filtrados->count(),
        ]);

        // Agrupar por Classe -> Turma, mantendo nome, curso, turno
        $agrupado = $filtrados
            ->groupBy(fn (Aluno $aluno) => $aluno->turmas->first()?->cursoClasseTurno?->cursoClasse?->classe?->nome ?? 'Sem classe')
            ->map(function ($alunosDaClasse) {
                return $alunosDaClasse
                    ->groupBy(fn (Aluno $aluno) => $aluno->turmas->first()?->nome ?? 'Sem turma')
                    ->map(function ($alunosDaTurma) {
                        return $alunosDaTurma->map(fn (Aluno $aluno) => [
                            'id' => $aluno->id,
                            'nome' => $aluno->inscricao?->candidato?->nome ?? $aluno->user?->nome,
                            'curso' => $aluno->inscricao?->cursoClasseTurno?->cursoClasse?->cursoTutelado?->instituicaoCurso?->curso?->nome,
                            'turma' => $aluno->turmas->first()?->nome,
                            'classe' => $aluno->turmas->first()?->cursoClasseTurno?->cursoClasse?->classe?->nome,
                            'turno' => $aluno->inscricao?->cursoClasseTurno?->turno?->nome,
                        ])->values();
                    });
            });

        return $agrupado->toArray();
    }

    public function create(Request $request)
    {
        $instituicaoId = $request->user()->instituicao_id;

        Log::info('PagamentoController@create - início', [
            'instituicao_id' => $instituicaoId,
            'aluno_id' => $request->query('aluno_id'),
        ]);

        $aluno = null;
        $cursoClasseIds = collect();
        $classeIds = collect();

        if ($request->filled('aluno_id')) {
            $aluno = Aluno::with([
                'user:id,nome,instituicao_id',
                'turmas' => fn ($q) => $q->wherePivot('is_historico', false)
                    ->with(['anoLectivo', 'cursoClasseTurno.cursoClasse']),
            ])->find($request->aluno_id);

            if ($aluno) {
                $cursoClasseIds = $aluno->turmas
                    ->map(fn ($t) => $t->cursoClasseTurno?->curso_classe_id)
                    ->filter()
                    ->unique()
                    ->values();

                $classeIds = $aluno->turmas
                    ->map(fn ($t) => $t->cursoClasseTurno?->cursoClasse?->classe_id)
                    ->filter()
                    ->unique()
                    ->values();

                Log::debug('PagamentoController@create - turmas do aluno', [
                    'aluno_id' => $aluno->id,
                    'total_turmas' => $aluno->turmas->count(),
                    'curso_classe_ids' => $cursoClasseIds->toArray(),
                    'classe_ids' => $classeIds->toArray(),
                ]);
            } else {
                Log::warning('PagamentoController@create - aluno não encontrado', ['aluno_id' => $request->aluno_id]);
            }
        }

        // Query de itens — abrange todas as classes do histórico do aluno
        $itensQuery = ItemPagavel::query()
            ->where('instituicao_id', $instituicaoId)
            ->ativos();

        if ($cursoClasseIds->isNotEmpty() || $classeIds->isNotEmpty()) {
            $itensQuery->where(function ($q) use ($cursoClasseIds, $classeIds) {
                $q->whereNull('curso_classe_id');

                if ($cursoClasseIds->isNotEmpty()) {
                    $q->orWhereIn('curso_classe_id', $cursoClasseIds);
                }

                if ($classeIds->isNotEmpty()) {
                    $q->orWhereExists(function ($sub) use ($classeIds) {
                        $sub->from('curso_classe')
                            ->whereColumn('curso_classe.id', 'itens_pagaveis.curso_classe_id')
                            ->whereIn('curso_classe.classe_id', $classeIds);
                    });
                }
            });
        } else {
            $itensQuery->whereNull('curso_classe_id');
            Log::debug('PagamentoController@create - sem turmas — só itens universais');
        }

        $itensPagaveis = $itensQuery
            ->with(['cursoClasse.classe', 'documento'])
            ->get(['id', 'nome', 'valor', 'tipo', 'frequencia', 'curso_classe_id', 'multa_dias_tolerancia', 'multa_valor']);

        $itensPagaveis->each(function (ItemPagavel $item) use ($aluno, $instituicaoId): void {
            $item->setAttribute(
                'tem_solicitacao_documento_pendente',
                $aluno !== null
                    && $item->tipo === 'documento'
                    && $item->consultaSolicitacaoDocumentoPendente($aluno->id, $instituicaoId)->exists(),
            );

            Log::debug('PagamentoController@create - ITEM RETORNADO', [
                'item_id' => $item->id,
                'item_nome' => $item->nome,
                'curso_classe_id' => $item->curso_classe_id,
                'classe_associada' => $item->cursoClasse?->classe?->nome ?? 'Nenhuma',
                'tipo' => $item->tipo,
                'frequencia' => $item->frequencia,
                'valor' => $item->valor,
                'tem_solicitacao_documento_pendente' => $item->tem_solicitacao_documento_pendente,
            ]);
        });

        $itemPagavelInicialId = null;
        $avisoEmolumentoPedido = null;
        if ($aluno && $request->filled('solicitacao_documento_id')) {
            $solicitacaoPedido = SolicitacaoDocumento::query()
                ->whereKey($request->query('solicitacao_documento_id'))
                ->where('aluno_id', $aluno->id)
                ->where('instituicao_origem_id', $instituicaoId)
                ->first();

            if ($solicitacaoPedido) {
                $itemPagavelInicial = $itensPagaveis
                    ->first(fn (ItemPagavel $item) => $item->tipo === 'documento'
                        && $item->consultaSolicitacaoDocumentoPendente($aluno->id, $instituicaoId)
                            ->whereKey($solicitacaoPedido->id)
                            ->exists());

                $itemPagavelInicialId = $itemPagavelInicial?->id;

                if (! $itemPagavelInicial) {
                    $avisoEmolumentoPedido = 'Não existe emolumento cadastrado para '.$solicitacaoPedido->tipoLabel.'. Cadastre o emolumento correspondente antes de registar o pagamento.';
                }
            }
        }

        Log::info('PagamentoController@create - total de itens retornados', [
            'total' => $itensPagaveis->count(),
        ]);

        $alunos = Aluno::query()
            ->whereHas('user', fn ($q) => $q->where('instituicao_id', $instituicaoId))
            ->with('user:id,nome')
            ->activos()
            ->get(['id', 'user_id'])
            ->sortBy(fn (Aluno $a) => $a->user->nome)
            ->values()
            ->map(fn (Aluno $a) => [
                'id' => $a->id,
                'nome' => $a->user->nome,
            ]);

        $paidRecord = [];
        $pendenciasComMulta = [];
        $pendencias = [];

        if ($request->filled('aluno_id') && $aluno) {
            $paidRecord = $this->paidRecordDoAluno($request->aluno_id);

            $pendencias = $this->verificador->pendenciasDoAluno($aluno);

            $pendenciasComMulta = collect($pendencias)
                ->filter(fn ($p) => $p['mes'] !== null)
                ->groupBy('item_pagavel_id')
                ->map(fn ($porItem) => $porItem->map(fn ($p) => [
                    'mes' => $p['mes'],
                    'ano' => $p['ano'],
                    'valor_base' => $p['valor_base'],
                    'multa' => $p['multa'],
                    'valor' => $p['valor'],
                ])->values())
                ->toArray();

            Log::debug('PagamentoController@create - pendências com multa', [
                'aluno_id' => $aluno->id,
                'total' => count($pendenciasComMulta),
            ]);
        }

        return Inertia::render('tenant/pagamentos/create', [
            'alunos' => $alunos,
            'itensPagaveis' => $itensPagaveis,
            'avisoEmolumentoPedido' => $avisoEmolumentoPedido,
            'paidRecord' => $paidRecord,
            'pendenciasComMulta' => $pendenciasComMulta,
            'pendenciasAluno' => $pendencias,
            'temDividasPendentes' => $pendencias !== [],
            'alunoInicialId' => $aluno?->id,
            'itemPagavelInicialId' => $itemPagavelInicialId,
            'solicitacaoDocumentoInicialId' => $request->query('solicitacao_documento_id'),
            'voltarParaPedidosDocumento' => $request->query('retorno') === 'pedidos-documentos',
        ]);
    }

    private function paidRecordDoAluno(string $alunoId): array
    {
        return PagamentoItem::query()
            ->where('aluno_id', $alunoId)
            ->whereHas('pagamento')
            ->get()
            ->groupBy('item_pagavel_id')
            ->map(fn ($linhas) => $linhas
                ->pluck('mes')
                ->filter(fn ($mes) => $mes !== null)
                ->map(fn ($mes) => (int) $mes)
                ->values()
                ->unique()
                ->values()
                ->all())
            ->toArray();
    }

    public function store(StorePagamentoRequest $request, TenantAuditLogger $auditLogger)
    {
        Log::info('PagamentoController@store - início', [
            'aluno_id' => $request->input('aluno_id'),
            'metodo' => $request->input('metodo'),
            'itens_count' => count($request->input('itens', [])),
        ]);

        $pagamento = DB::transaction(function () use ($request, $auditLogger): Pagamento {
            $aluno = Aluno::query()
                ->whereKey($request->input('aluno_id'))
                ->lockForUpdate()
                ->firstOrFail();

            $valorTotal = 0;
            $linhasParaCriar = [];
            $periodosNestePagamento = [];
            $solicitacoesDocumentoNestePagamento = [];

            foreach ($request->input('itens') as $linha) {
                $item = ItemPagavel::query()
                    ->with('documento')
                    ->where('instituicao_id', $request->user()->instituicao_id)
                    ->findOrFail($linha['item_pagavel_id']);
                $solicitacaoDocumento = $item
                    ->consultaSolicitacaoDocumentoPendente(
                        $request->input('aluno_id'),
                        $request->user()->instituicao_id,
                    )
                    ->lockForUpdate()
                    ->first();
                $meses = $item->frequencia === 'mensal' ? $linha['meses'] : [0];

                if (
                    $solicitacaoDocumento
                    && isset($solicitacoesDocumentoNestePagamento[$solicitacaoDocumento->id])
                ) {
                    throw ValidationException::withMessages([
                        'itens' => 'O mesmo pedido de documento não pode ser incluído mais de uma vez no pagamento.',
                    ]);
                }

                if ($solicitacaoDocumento) {
                    $solicitacoesDocumentoNestePagamento[$solicitacaoDocumento->id] = true;
                }

                if (! $solicitacaoDocumento) {
                    foreach ($meses as $mes) {
                        $periodo = implode(':', [
                            $request->input('aluno_id'),
                            $item->id,
                            $linha['ano'],
                            $mes,
                        ]);

                        if (isset($periodosNestePagamento[$periodo])) {
                            throw ValidationException::withMessages([
                                'itens' => "O item '{$item->nome}' foi repetido no mesmo período do pagamento.",
                            ]);
                        }

                        $periodosNestePagamento[$periodo] = true;

                        $jaExiste = PagamentoItem::query()
                            ->where('aluno_id', $request->input('aluno_id'))
                            ->where('item_pagavel_id', $item->id)
                            ->where('ano', $linha['ano'])
                            ->where('mes', $mes)
                            ->whereHas('pagamento')
                            ->exists();

                        if ($jaExiste) {
                            throw ValidationException::withMessages([
                                'itens' => "O item '{$item->nome}' já foi pago para o período indicado.",
                            ]);
                        }
                    }

                    if (
                        $item->frequencia === 'unico'
                        && PagamentoItem::query()
                            ->where('aluno_id', $request->input('aluno_id'))
                            ->where('item_pagavel_id', $item->id)
                            ->whereHas('pagamento')
                            ->exists()
                    ) {
                        throw ValidationException::withMessages([
                            'itens' => "O item '{$item->nome}' é de pagamento único e já foi pago anteriormente.",
                        ]);
                    }
                }

                $temValorManual = array_key_exists('valor', $linha) && $linha['valor'] !== null && $linha['valor'] !== '';

                foreach ($meses as $mes) {
                    if ($temValorManual) {
                        // Utilizador sobrepôs o valor manualmente (ex: desconto,
                        // acordo especial) — respeita-se tal como já acontecia.
                        $valorUnitario = (float) $linha['valor'];

                        Log::debug('PagamentoController@store - valor manual aplicado (multa não recalculada)', [
                            'item_id' => $item->id,
                            'mes' => $mes,
                            'ano' => $linha['ano'],
                            'valor_manual' => $valorUnitario,
                        ]);
                    } elseif ($item->frequencia === 'mensal') {
                        // Calcula o valor correto incluindo multa por atraso,
                        // usando a mesma lógica que gerou a pendência mostrada
                        // ao utilizador — evita cobrar só a propina "seca".
                        $valores = $this->verificador->valorComMulta($item, $mes, $linha['ano']);
                        $valorUnitario = $valores['valor'];

                        Log::debug('PagamentoController@store - valor calculado com multa', [
                            'item_id' => $item->id,
                            'mes' => $mes,
                            'ano' => $linha['ano'],
                            'valor_base' => $valores['valor_base'],
                            'multa' => $valores['multa'],
                            'valor_total_mes' => $valorUnitario,
                        ]);
                    } else {
                        $valorUnitario = (float) $item->valor;
                    }

                    $linhasParaCriar[] = [
                        'item_pagavel_id' => $item->id,
                        'aluno_id' => $request->input('aluno_id'),
                        'solicitacao_documento_id' => $solicitacaoDocumento?->id,
                        'mes' => $mes,
                        'ano' => $linha['ano'],
                        'valor' => $valorUnitario,
                    ];
                    $valorTotal += $valorUnitario;
                }

                Log::debug('PagamentoController@store - item processado', [
                    'item_id' => $item->id,
                    'item_nome' => $item->nome,
                    'frequencia' => $item->frequencia,
                    'meses' => $meses,
                    'tem_valor_manual' => $temValorManual,
                ]);
            }

            $pendenciasDoAluno = $this->verificador->pendenciasDoAluno($aluno);
            if ($solicitacoesDocumentoNestePagamento !== [] && $pendenciasDoAluno !== []) {
                $itensComDivida = collect($pendenciasDoAluno)
                    ->pluck('item_pagavel_id')
                    ->filter()
                    ->unique();

                $temDividaNestePagamento = collect($request->input('itens'))
                    ->contains(fn (array $linha): bool => $itensComDivida->contains($linha['item_pagavel_id'] ?? null));

                if (! $temDividaNestePagamento) {
                    throw ValidationException::withMessages([
                        'itens' => 'Pague primeiro as dívidas de propina antes de pagar o emolumento deste documento.',
                    ]);
                }
            }

            $pagamento = Pagamento::create([
                'aluno_id' => $request->input('aluno_id'),
                'instituicao_id' => $request->user()->instituicao_id,
                'registado_por' => $request->user()->id,
                'data_pagamento' => $request->input('data_pagamento'),
                'valor_total' => $valorTotal,
                'metodo' => $request->input('metodo'),
                'referencia' => $request->input('referencia'),
                'observacoes' => $request->input('observacoes'),
            ]);

            $pagamento->itens()->createMany($linhasParaCriar);

            $solicitacoesDocumento = collect($linhasParaCriar)
                ->pluck('solicitacao_documento_id')
                ->filter()
                ->unique();

            foreach ($solicitacoesDocumento as $solicitacaoId) {
                SolicitacaoDocumento::query()
                    ->whereKey($solicitacaoId)
                    ->lockForUpdate()
                    ->firstOrFail()
                    ->associarPagamento(
                        (string) $pagamento->getKey(),
                        $pagamento->data_pagamento,
                    );
            }

            $auditLogger->record(
                $request,
                $request->user(),
                AuditEvent::ACTION_PAYMENT_CREATED,
                $pagamento,
                'Pagamento',
                [
                    'valor_total' => $valorTotal,
                    'metodo' => $pagamento->metodo,
                    'itens_count' => count($linhasParaCriar),
                ],
            );

            Log::info('PagamentoController@store - pagamento registado', [
                'pagamento_id' => $pagamento->id,
                'valor_total' => $valorTotal,
                'itens_quantidade' => count($linhasParaCriar),
            ]);

            return $pagamento;
        });

        $this->gerarRecibo->handle($pagamento);

        $aluno = Aluno::with('user')->find($request->input('aluno_id'));
        if ($aluno?->user) {
            $this->notificarPagamentoRegistado($aluno->user, $pagamento);
        }

        $this->resolverNotificacoesSePropinaEmDia($request->input('aluno_id'));

        if ($request->boolean('voltar_para_pedidos_documentos')) {
            $pagamentoTemDocumento = $pagamento->itens()
                ->whereNotNull('solicitacao_documento_id')
                ->exists();

            if ($request->filled('solicitacao_documento_id') && ! $pagamentoTemDocumento) {
                return redirect()->route('tenant.dashboard.pagamentos.create', [
                    'aluno_id' => $request->input('aluno_id'),
                    'solicitacao_documento_id' => $request->input('solicitacao_documento_id'),
                    'retorno' => 'pedidos-documentos',
                ])->with('success', 'Pagamento registado. Os itens pendentes foram actualizados.');
            }

            return redirect()->route('tenant.dashboard.solicitacoes-documentos.colegio.index')
                ->with('success', 'Pagamento registado com sucesso.');
        }

        return redirect()->route('tenant.dashboard.pagamentos.index')->with('success', 'Pagamento registado com sucesso.');
    }

    /**
     * Depois de registar um pagamento, verifica se o aluno ficou em dia
     * com as propinas. Se sim, marca como lidas as notificações de
     * "propina em atraso" que ainda estavam por ler. Se ainda houver
     * dívida (ex: pagou só parte dos meses), a notificação mantém-se.
     */
    private function resolverNotificacoesSePropinaEmDia(string $alunoId): void
    {
        Log::debug('PagamentoController@resolverNotificacoesSePropinaEmDia - início', [
            'aluno_id' => $alunoId,
        ]);

        $aluno = Aluno::with('user')->find($alunoId);

        if (! $aluno || ! $aluno->user) {
            Log::debug('PagamentoController@resolverNotificacoesSePropinaEmDia - aluno ou user não encontrado', [
                'aluno_id' => $alunoId,
            ]);

            return;
        }

        $pendencias = $this->verificador->pendenciasDoAluno($aluno);

        $this->notificador->resolverSePropinaEmDia($aluno->user, $pendencias);
    }

    public function show(Pagamento $pagamento)
    {
        Log::info('PagamentoController@show - início', ['pagamento_id' => $pagamento->id]);

        $pagamento->load(['aluno.user:id,nome', 'registadoPor:id,nome']);
        $aluno = $pagamento->aluno;
        $nomeAluno = $aluno?->trashed()
            ? 'Aluno removido'
            : ($aluno?->user?->nome ?? 'Aluno removido');

        $itens = $pagamento->itens()
            ->with('itemPagavel:id,nome,frequencia,valor')
            ->orderBy('ano')
            ->orderBy('mes')
            ->paginate(10)
            ->through(function ($item) {
                $valorBase = (float) ($item->itemPagavel->valor ?? $item->valor);
                $valorPago = (float) $item->valor;
                $multa = max(0, round($valorPago - $valorBase, 2));

                Log::debug('PagamentoController@show - item com cálculo de multa', [
                    'item_id' => $item->id,
                    'item_pagavel_id' => $item->item_pagavel_id,
                    'valor_pago' => $valorPago,
                    'valor_base_atual_do_catalogo' => $valorBase,
                    'multa_calculada' => $multa,
                ]);

                return [
                    'id' => $item->id,
                    'nome' => $item->itemPagavel->nome,
                    'frequencia' => $item->itemPagavel->frequencia,
                    'mes' => $item->mes,
                    'ano' => $item->ano,
                    'valor' => $item->valor,
                    'valor_base' => $valorBase,
                    'multa' => $multa,
                ];
            })
            ->withQueryString();

        Log::debug('PagamentoController@show - itens retornados', ['total' => $itens->total()]);

        return Inertia::render('tenant/pagamentos/show', [
            'pagamento' => [
                'id' => $pagamento->id,
                'aluno' => $nomeAluno,
                'registado_por' => $pagamento->registadoPor->nome,
                'data_pagamento' => $pagamento->data_pagamento->format('d/m/Y'),
                'valor_total' => $pagamento->valor_total,
                'metodo' => $pagamento->metodo,
                'referencia' => $pagamento->referencia,
                'observacoes' => $pagamento->observacoes,
                'itens' => $itens,
            ],
        ]);
    }

    public function edit(Pagamento $pagamento)
    {
        Log::info('PagamentoController@edit - início', ['pagamento_id' => $pagamento->id]);

        return Inertia::render('tenant/pagamentos/edit', [
            'pagamento' => $pagamento->load('itens.itemPagavel', 'aluno'),
        ]);
    }

    public function update(UpdatePagamentoRequest $request, Pagamento $pagamento, TenantAuditLogger $auditLogger)
    {
        Log::info('PagamentoController@update - início', [
            'pagamento_id' => $pagamento->id,
            'dados' => $request->validated(),
        ]);

        $before = $pagamento->only(['data_pagamento', 'valor_total', 'metodo']);
        $pagamento->update($request->validated());
        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_PAYMENT_UPDATED,
            $pagamento,
            'Pagamento',
            [
                'before' => $before,
                'after' => $pagamento->only(['data_pagamento', 'valor_total', 'metodo']),
            ],
        );

        Log::info('PagamentoController@update - pagamento atualizado', ['pagamento_id' => $pagamento->id]);

        return back()->with('success', 'Pagamento atualizado com sucesso.');
    }

    public function destroy(Request $request, Pagamento $pagamento, TenantAuditLogger $auditLogger)
    {
        // $this->authorize('delete', $pagamento);

        Log::warning('PagamentoController@destroy - anulando pagamento', [
            'pagamento_id' => $pagamento->id,
            'aluno_id' => $pagamento->aluno_id,
            'valor_total' => $pagamento->valor_total,
        ]);

        $itens = $pagamento->itens()->with('solicitacaoDocumento')->get();
        $solicitacoesDocumento = $itens
            ->pluck('solicitacaoDocumento')
            ->filter();

        if ($solicitacoesDocumento->contains(fn (SolicitacaoDocumento $solicitacao): bool => $solicitacao->data_encaminhamento !== null)) {
            return back()->withErrors([
                'pagamento' => 'Não é possível anular um pagamento depois de o pedido de certificado ter sido encaminhado à tutela.',
            ]);
        }

        $alunoId = $pagamento->aluno_id;

        DB::transaction(function () use ($request, $pagamento, $solicitacoesDocumento, $auditLogger): void {
            foreach ($solicitacoesDocumento as $solicitacao) {
                $solicitacao->forceFill([
                    'pagamento_id' => null,
                    'estado_pagamento' => 'pendente',
                    'data_pagamento_confirmado' => null,
                ])->save();
            }

            $pagamento->itens()->delete();
            $pagamento->delete();
            $auditLogger->record(
                $request,
                $request->user(),
                AuditEvent::ACTION_PAYMENT_DELETED,
                $pagamento,
                'Pagamento',
                ['valor_total' => $pagamento->valor_total],
            );
        });

        Log::info('PagamentoController@destroy - pagamento anulado', ['pagamento_id' => $pagamento->id]);

        // Depois de anular, a dívida que este pagamento tinha "resolvido"
        // pode voltar a existir. Se voltar, é preciso reactivar o aviso
        // para o aluno — caso contrário ele fica em atraso sem qualquer
        // notificação, já que a anterior foi marcada como lida no momento
        // do pagamento.
        $this->notificarSePropinaVoltouEmAtraso($alunoId);

        return back()->with('success', 'Pagamento anulado com sucesso.');
    }

    /**
     * Depois de anular um pagamento, verifica se o aluno voltou a ter
     * pendências de propina. Se sim, cria uma notificação nova (com
     * assinatura própria do estado actual da dívida), para o aluno não
     * ficar em atraso sem qualquer aviso.
     */
    private function notificarSePropinaVoltouEmAtraso(string $alunoId): void
    {
        Log::debug('PagamentoController@notificarSePropinaVoltouEmAtraso - início', [
            'aluno_id' => $alunoId,
        ]);

        $aluno = Aluno::with('user')->find($alunoId);

        if (! $aluno || ! $aluno->user) {
            Log::debug('PagamentoController@notificarSePropinaVoltouEmAtraso - aluno ou user não encontrado', [
                'aluno_id' => $alunoId,
            ]);

            return;
        }

        $pendencias = $this->verificador->pendenciasDoAluno($aluno);

        $this->notificador->notificarSeEmAtraso($aluno->user, $pendencias);
    }
}
