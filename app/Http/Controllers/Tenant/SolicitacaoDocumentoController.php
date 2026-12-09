<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Tenant\SolicitacaoDocumento\EmitirSolicitacaoDocumento;
use App\Actions\Tenant\SolicitacaoDocumento\EncaminharCertificadosParaTutela;
use App\Enums\TutelaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreSolicitacaoDocumentoRequest;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\User;
use App\Services\Tenant\DocumentosNavigationService;
use App\Services\Tenant\ElegibilidadeDocumentoService;
use App\Services\Tenant\SolicitacaoDocumento\EnviarCertificadoParaTutela;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SolicitacaoDocumentoController extends Controller
{
    public function __construct(
        private readonly DocumentosNavigationService $documentosNavigation,
    ) {}

    // =======================================================================
    // ALUNO
    // =======================================================================

    /**
     * Página do aluno – lista as suas solicitações.
     *
     * Modo "Estado dos pedidos" (predefinido): mostra apenas pedidos em curso
     * (exclui entregues e rejeitados).
     *
     * Modo "Histórico" (?ver=historico): mostra apenas pedidos com estado
     * final (rejeitado / entregue).
     */
    public function index(Request $request): Response
    {
        $user = $this->tenantUser();
        $aluno = optional($user)->aluno;
        [
            'turma' => $turmaAtual,
            'curso' => $cursoAtual,
            'classe' => $classeAtual,
            'ano_lectivo' => $anoLectivoAtual,
        ] = $this->contextoAcademico($aluno);

        $elegibilidade = new ElegibilidadeDocumentoService;
        $podeCertificado = $aluno
            ? $elegibilidade->podeSolicitarCertificado($aluno)
            : false;

        $tipos = config('documentos.types_base', []);

        if ($podeCertificado) {
            $tipos[] = config('documentos.certificado');
        }

        $modoHistorico = $request->query('ver') === 'historico';

        $solicitacoesQuery = $aluno
            ? $aluno->solicitacoesDocumentos()
            : null;

        if ($solicitacoesQuery) {
            $solicitacoesQuery->with($this->relacoesCursoSolicitacao());
            $this->filtrarPorModo($solicitacoesQuery, $modoHistorico);
        }

        $solicitacoes = $solicitacoesQuery
            ? $solicitacoesQuery
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaAluno($solicitacao))
            : [];

        $classesDisponiveis = $aluno ? $elegibilidade->classesDisponiveisParaDeclaracao($aluno) : [];

        $bloqueiosTipo = [];
        if ($aluno) {
            foreach ($tipos as $tipoConfig) {
                $tipoValor = $tipoConfig['value'] ?? $tipoConfig;
                if (! is_string($tipoValor)) {
                    continue;
                }

                $bloqueio = $this->verificarBloqueioSolicitacao($aluno, $tipoValor);
                if ($bloqueio) {
                    $bloqueiosTipo[$tipoValor] = $bloqueio;
                }
            }
        }

        return Inertia::render('tenant/solicitacoes-documentos/aluno/index', [
            'solicitacoes' => $solicitacoes,
            'tipos' => $tipos,
            'classes_disponiveis' => $classesDisponiveis,
            'pode_certificado' => $podeCertificado,
            'bloqueios_tipo' => $bloqueiosTipo,
            'ver' => $request->query('ver'),
            'curso_atual' => $cursoAtual ? ['id' => $cursoAtual->id, 'nome' => $cursoAtual->nome] : null,
            'turma_atual' => $turmaAtual ? ['id' => $turmaAtual->id, 'nome' => $turmaAtual->nome] : null,
            'classe_atual' => $classeAtual ? ['id' => $classeAtual->id, 'nome' => $classeAtual->nome] : null,
            'ano_lectivo_atual' => $anoLectivoAtual ? ['id' => $anoLectivoAtual->id, 'nome' => $anoLectivoAtual->nome] : null,
            'user' => ['id' => $user?->id, 'nome' => $user?->nome],
        ]);
    }

    /**
     * Cria uma nova solicitação (aluno).
     */
    public function store(
        StoreSolicitacaoDocumentoRequest $request,
    ): RedirectResponse {
        $validated = $request->validated();
        $aluno = $request->user('tenant')?->aluno;

        if (! $aluno) {
            return back()->withErrors(['aluno' => 'Não foi possível identificar o aluno autenticado.']);
        }

        $bloqueio = $this->verificarBloqueioSolicitacao($aluno, $validated['tipo_documento']);
        if ($bloqueio) {
            return back()->withErrors(['tipo_documento' => $bloqueio['mensagem']]);
        }

        [
            'turma' => $turmaAtual,
            'curso_tutelado' => $cursoTutelado,
            'curso' => $cursoAtual,
            'classe' => $classeAtual,
            'ano_lectivo' => $anoLectivoAtual,
        ] = $this->contextoAcademico($aluno);

        $emitidoPelaTutela = in_array(
            $validated['tipo_documento'],
            SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA,
            true,
        );
        $contextoTutela = $emitidoPelaTutela
            ? (new ElegibilidadeDocumentoService)->contextoCertificado($aluno, $validated['tipo_documento'])
            : null;

        if ($emitidoPelaTutela && ! $contextoTutela) {
            abort(422, 'O curso tutelado não tem uma instituição tutora activa autorizada a emitir este documento.');
        }

        $validated['curso_id'] = $cursoAtual?->id;
        $validated['turma_id'] = $turmaAtual?->id;
        $validated['classe_id'] = $validated['tipo_documento'] === 'declaracao_com_notas'
            ? $validated['classe_id']
            : $classeAtual?->id;
        $validated['ano_lectivo_id'] = $anoLectivoAtual?->id;

        $instituicaoOrigem = $aluno->instituicao_id ?? $request->user('tenant')?->instituicao_id;
        $instituicaoTutora = $emitidoPelaTutela
            ? $contextoTutela['instituicao_tutora_id']
            : $cursoTutelado?->instituicao_tutora_id;
        $instituicaoEmissora = $emitidoPelaTutela
            ? $contextoTutela['instituicao_tutora_id']
            : $instituicaoOrigem;

        $solicitacao = SolicitacaoDocumento::create([
            'aluno_id' => $aluno->id,
            'curso_id' => $validated['curso_id'] ?? null,
            'turma_id' => $validated['turma_id'] ?? null,
            'curso_tutelado_id' => $cursoTutelado?->id,
            'classe_id' => $validated['classe_id'] ?? null,
            'ano_lectivo_id' => $validated['ano_lectivo_id'] ?? null,
            'instituicao_origem_id' => $instituicaoOrigem,
            'instituicao_tutora_id' => $instituicaoTutora,
            'tenant_tutor_id' => $contextoTutela['tenant_tutor_id'] ?? null,
            'curso_tutelado_shared_id' => $contextoTutela['curso_tutelado_shared_id'] ?? null,
            'instituicao_aprovadora_id' => null,
            'instituicao_emissora_id' => $instituicaoEmissora,
            'tipo_documento' => $validated['tipo_documento'],
            'motivo' => $validated['motivo'],
            'observacoes' => $validated['observacoes'] ?? null,
            'status' => 'pendente',
            'numero_processo' => SolicitacaoDocumento::gerarNumeroProcesso($instituicaoEmissora),
            'data_solicitacao' => now(),
        ]);

        return redirect()->route('tenant.dashboard.solicitacoes-documentos.index')
            ->with('success', 'Solicitação de '.$solicitacao->tipoLabel.' registada com sucesso. Aguarde a análise da sua solicitação.');
    }

    // =======================================================================
    // COLÉGIO
    // =======================================================================

    /**
     * Página do colégio.
     * - Predefinido: Estado dos pedidos (em curso)
     * - ?ver=historico: Histórico (rejeitado + entregue)
     *
     * Institutos acompanham os pedidos na página de emissão.
     */
    public function colegioIndex(): Response
    {
        $user = $this->tenantUser();

        $this->abortSeAlunoOuCandidato($user);

        $instituicao = $user?->instituicao;

        if ($instituicao?->tipo === 'instituto') {
            return redirect()->route('tenant.dashboard.solicitacoes-documentos.emissao.index');
        }

        if (! $instituicao || $instituicao->tipo !== 'colegio') {
            abort(403, 'Acesso apenas para colégios.');
        }

        $instituicaoId = $instituicao->id;

        $solicitacoes = SolicitacaoDocumento::query()
            ->where('instituicao_origem_id', $instituicaoId)
            ->with($this->relacoesCursoSolicitacao())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaColegio($solicitacao));

        return Inertia::render('tenant/solicitacoes-documentos/colegio/index', [
            'solicitacoes' => $solicitacoes,
            'instituicao_id' => $instituicaoId,
            'navegacao_documentos' => $this->documentosNavigation->links($user, 'colegio'),
        ]);
    }

    /**
     * Envia um pedido pendente para a tutela (apenas para colégios).
     */
    public function enviarParaTutela(
        SolicitacaoDocumento $solicitacao,
        EnviarCertificadoParaTutela $enviarCertificado,
    ): RedirectResponse {
        $user = $this->tenantUser();

        if (
            ! $user?->instituicao_id
            || $user->instituicao_id !== $solicitacao->instituicao_origem_id
            || $user->instituicao?->tipo !== 'colegio'
            || ! $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])
        ) {
            abort(403, 'Sem permissão para encaminhar este pedido.');
        }

        if (
            $solicitacao->emitidoPelaTutela()
            && ! $solicitacao->prontoParaTratamento()
        ) {
            abort(422, 'O pedido tem de estar aprovado e pago antes de ser enviado à tutela.');
        }

        if (! $solicitacao->emitidoPelaTutela()) {
            if (! $solicitacao->temTutelaExterna()) {
                abort(422, 'Só é possível encaminhar pedidos com uma instituição tutora externa.');
            }

            if ($solicitacao->status !== SolicitacaoDocumento::STATUS_PENDENTE) {
                abort(422, 'Só é possível encaminhar pedidos pendentes.');
            }

            if ($solicitacao->data_encaminhamento) {
                return back()->with('info', 'Este pedido já foi encaminhado para a instituição tutora.');
            }

            $solicitacao->encaminharParaTutela();

            return back()->with('success', 'Pedido de '.$solicitacao->tipoLabel.' encaminhado para a tutela.');
        }

        if (! $enviarCertificado->handle($solicitacao)) {
            return back()->with('info', 'Este pedido já foi encaminhado para a instituição tutora.');
        }

        return back()->with('success', 'Documento encaminhado para a instituição tutora para análise e emissão.');
    }

    public function encaminharCertificados(
        EncaminharCertificadosParaTutela $encaminharCertificados,
    ): RedirectResponse {
        $user = $this->tenantUser();

        if (
            ! $user?->instituicao_id
            || $user->instituicao?->tipo !== 'colegio'
            || ! $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])
        ) {
            abort(403, 'Sem permissão para encaminhar documentos.');
        }

        $quantidade = $encaminharCertificados->handle($user->instituicao_id);

        return back()->with(
            'success',
            $quantidade > 0
                ? "{$quantidade} documento(s) encaminhado(s) para a tutela."
                : 'Não existem documentos aprovados e pagos prontos para encaminhar.',
        );
    }

    // =======================================================================
    // TUTELA
    // =======================================================================

    /**
     * Dashboard da tutela (resumo).
     */
    public function tutelaDashboard(): Response
    {
        $user = $this->tenantUser();

        $query = SolicitacaoDocumento::query()
            ->where('instituicao_tutora_id', $user?->instituicao_id)
            ->where(function (Builder $query) use ($user): void {
                $query->where('instituicao_origem_id', $user?->instituicao_id)
                    ->orWhereNotNull('data_encaminhamento');
            });

        return Inertia::render('tenant/solicitacoes-documentos/tutela/index', [
            'total' => (clone $query)->count(),
            'pendentes' => (clone $query)->where('status', 'pendente')->count(),
            'aprovadas' => (clone $query)->where('status', 'aprovado')->count(),
            'rejeitadas' => (clone $query)->where('status', 'rejeitado')->count(),
            'instituicao_id' => $user?->instituicao_id,
        ]);
    }

    /**
     * Página da tutela.
     * - Predefinido: Estado dos pedidos (em curso)
     * - ?ver=historico: Histórico (rejeitado + entregue)
     */
    public function tutelaIndex(Request $request): Response
    {
        $user = $this->tenantUser();

        $this->abortSeAlunoOuCandidato($user);

        $instituicao = $user?->instituicao;
        if (! $instituicao || $instituicao->tipo !== 'instituto') {
            abort(403, 'Acesso apenas para institutos.');
        }

        $instituicaoId = $instituicao->id;
        $modoHistorico = $request->query('ver') === 'historico';

        $queryTuteladas = SolicitacaoDocumento::query()
            ->with([
                ...$this->relacoesCursoSolicitacao(),
                'aluno.user',
            ])
            ->where('instituicao_tutora_id', $instituicaoId)
            ->where(function (Builder $query) use ($instituicaoId): void {
                $query->whereNotNull('tenant_origem_id')
                    ->orWhere('instituicao_origem_id', '!=', $instituicaoId);
            })
            ->whereNotNull('data_encaminhamento')
            ->when(
                $modoHistorico,
                fn (Builder $query) => $query->whereIn('estado_tutela', ['emitido', 'devolvido']),
                fn (Builder $query) => $query->where('estado_tutela', 'solicitado'),
            );

        $solicitacoesTuteladas = $queryTuteladas
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaTutela($solicitacao, 'Colégio'));

        $opcoesTutela = $this->opcoesTutelaParaFiltro();

        return Inertia::render('tenant/solicitacoes-documentos/tutela/index', [
            'solicitacoes_tuteladas' => $solicitacoesTuteladas,
            'ver' => $request->query('ver'),
            'instituicao_id' => $instituicaoId,
            'instituicoes_tuteladas_filtro' => $opcoesTutela['instituicoes'],
            'cursos_tutelados_filtro' => $opcoesTutela['cursos'],
            'navegacao_documentos' => $this->documentosNavigation->links($user, 'tutela'),
        ]);
    }

    // =======================================================================
    // EMISSÃO
    // =======================================================================

    public function emissaoIndex(): Response
    {
        $user = $this->tenantUser();

        $this->abortSeAlunoOuCandidato($user);
        $this->garantirAcessoEmissao($user);

        $incluirPedidosLocais = $user?->instituicao?->tipo === 'instituto';
        $instituicaoId = $user?->instituicao_id;

        $solicitacoes = $this->consultaParaEmissao($user?->instituicao_id)
            ->where(function (Builder $query) use ($incluirPedidosLocais, $instituicaoId): void {
                $query->where(function (Builder $query): void {
                    $query->whereNull('tenant_origem_id')
                        ->whereIn('status', ['aprovado', 'pago'])
                        ->whereNotNull('data_aprovacao')
                        ->where('estado_pagamento', 'pago')
                        ->whereNull('data_emissao');
                });

                if ($incluirPedidosLocais) {
                    $query->orWhere(function (Builder $query) use ($instituicaoId): void {
                        $query->whereNull('tenant_origem_id')
                            ->where('instituicao_origem_id', $instituicaoId)
                            ->where(function (Builder $query): void {
                                $query->whereIn('status', [
                                    SolicitacaoDocumento::STATUS_PENDENTE,
                                    SolicitacaoDocumento::STATUS_APROVADO,
                                    SolicitacaoDocumento::STATUS_PAGO,
                                ])
                                    ->orWhere('status', SolicitacaoDocumento::STATUS_ENTREGUE)
                                    ->orWhereNotNull('data_levantamento');
                            });
                    });
                }

                $query->orWhere(function (Builder $query): void {
                    $query->whereNotNull('tenant_origem_id')
                        ->where('estado_tutela', 'solicitado')
                        ->whereIn('status', [
                            SolicitacaoDocumento::STATUS_APROVADO,
                            SolicitacaoDocumento::STATUS_PAGO,
                        ])
                        ->whereNotNull('data_aprovacao')
                        ->where('estado_pagamento', 'pago');
                })->orWhere(function (Builder $query): void {
                    $query->whereNotNull('tenant_origem_id')
                        ->where('estado_tutela', 'emitido')
                        ->whereNotNull('data_emissao');
                })->orWhere(function (Builder $query): void {
                    $query->whereNull('tenant_origem_id')
                        ->where('status', SolicitacaoDocumento::STATUS_PRONTO)
                        ->whereNotNull('data_emissao')
                        ->whereNull('data_levantamento');
                })->orWhere(function (Builder $query): void {
                    $query->whereNotNull('tenant_origem_id')
                        ->whereIn('tipo_documento', SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA)
                        ->where('estado_tutela', 'entregue');
                });
            })
            ->orderByDesc('created_at')
            ->get();

        $this->resolverCursoTuteladoLegado($solicitacoes);

        $solicitacoes = $solicitacoes
            ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaEmissao($solicitacao));

        $opcoesTutela = $this->opcoesTutelaParaFiltro();

        return Inertia::render('tenant/solicitacoes-documentos/emissao/index', [
            'solicitacoes' => $solicitacoes,
            'instituicao_id' => $user?->instituicao_id,
            'instituicao_tipo' => $user?->instituicao?->tipo,
            'instituicoes_tuteladas_filtro' => $opcoesTutela['instituicoes'],
            'cursos_tutelados_filtro' => $opcoesTutela['cursos'],
            'cursos_instituicao_filtro' => $this->cursosInstituicaoParaFiltro(
                $user?->instituicao?->tipo === 'instituto' ? $instituicaoId : null
            ),
            'navegacao_documentos' => $this->documentosNavigation->links($user, 'emissao'),
        ]);
    }

    // =======================================================================
    // HISTÓRICO (AJAX)
    // =======================================================================

    /**
     * Retorna o histórico de solicitações para uso dinâmico via AJAX.
     */
    public function history(Request $request): JsonResponse
    {
        $user = $this->tenantUser();

        if (! $user) {
            return response()->json(['message' => 'Não autorizado'], 401);
        }

        $estadosFinais = ['rejeitado', 'entregue'];

        if ($user->hasRole('Aluno') || $user->hasRole('Candidato')) {
            $aluno = $user->aluno;
            if (! $aluno) {
                return response()->json(['data' => []]);
            }

            $solicitacoes = $aluno->solicitacoesDocumentos()
                ->with($this->relacoesCursoSolicitacao())
                ->where(function (Builder $query) use ($estadosFinais): void {
                    $query->whereIn('status', $estadosFinais)
                        ->orWhere(function (Builder $query): void {
                            $query->whereIn('tipo_documento', SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA)
                                ->where('estado_tutela', 'entregue');
                        })
                        ->orWhereNotNull('data_levantamento');
                })
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaAluno($solicitacao));

            return response()->json(['data' => $solicitacoes]);
        }

        $instituicao = $user?->instituicao;
        if (! $instituicao) {
            return response()->json(['data' => []]);
        }

        $instituicaoId = $instituicao->id;

        if ($instituicao->tipo === 'colegio') {
            $solicitacoes = SolicitacaoDocumento::query()
                ->where('instituicao_origem_id', $instituicaoId)
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaColegio($solicitacao));

            return response()->json(['data' => $solicitacoes]);
        }

        if ($instituicao->tipo === 'instituto') {
            $origemSelecionada = (string) $request->query('origem', 'proprio');
            $query = SolicitacaoDocumento::query()
                ->with([
                    ...$this->relacoesCursoSolicitacao(),
                    'aluno.user',
                    'instituicaoOrigem:id,nome',
                ]);

            if ($origemSelecionada === 'proprio') {
                $query->where('instituicao_origem_id', $instituicaoId)
                    ->whereNull('tenant_origem_id');
            } else {
                $query->where('instituicao_tutora_id', $instituicaoId)
                    ->where('tenant_origem_id', $origemSelecionada)
                    ->whereNotNull('data_encaminhamento');
            }

            $solicitacoes = $query
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaTutela($solicitacao, 'Instituição'));

            return response()->json(['data' => $solicitacoes]);
        }

        return response()->json(['data' => []]);
    }

    // =======================================================================
    // AÇÕES
    // =======================================================================

    public function processarDecisao(Request $request, SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        if (! $this->decidir($solicitacao)) {
            abort(403, 'Sem permissão para decidir este pedido.');
        }

        if (! $this->decisaoDisponivel($solicitacao)) {
            abort(422, 'Só é possível decidir pedidos pendentes ou pagos ainda não aprovados.');
        }

        $request->validate([
            'decisao' => 'required|in:aprovado,rejeitado',
        ]);

        if ($request->decisao === 'aprovado') {
            $solicitacao->aprovar(
                instituicaoAprovadoraId: $this->tenantUser()->instituicao_id,
                observacoes: $request->input('observacoes')
            );
            $mensagem = 'Pedido aprovado com sucesso.';
        } else {
            $solicitacao->rejeitar();
            $mensagem = 'Pedido rejeitado.';
        }

        return back()->with('success', $mensagem);
    }

    public function marcarComoPagoAction(Request $request, SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        if (
            $solicitacao->emitidoPelaTutela()
            && ($solicitacao->temTutelaExterna() || $solicitacao->eEspelhoNaTutela())
        ) {
            abort(422, 'O pagamento deste documento deve ser registado no módulo de pagamentos do colégio.');
        }

        if (! $this->marcarComoPago($solicitacao)) {
            abort(403, 'Sem permissão para marcar como pago.');
        }

        if ($solicitacao->status !== SolicitacaoDocumento::STATUS_APROVADO) {
            abort(422, 'Aprove o pedido antes de registar o pagamento.');
        }

        if ($solicitacao->estado_pagamento === 'pago') {
            return back()->with('info', 'Este documento já foi marcado como pago.');
        }

        $solicitacao->marcarComoPago();

        return back()->with('success', 'Pagamento registado com sucesso.');
    }

    public function emitir(
        SolicitacaoDocumento $solicitacao,
        EmitirSolicitacaoDocumento $emitirSolicitacao,
    ): RedirectResponse {
        if (! $this->marcarComoPronto($solicitacao)) {
            abort(403, 'Sem permissão para marcar como pronto.');
        }

        if ($solicitacao->emitidoPelaTutela()) {
            $this->garantirAcessoEmissao($this->tenantUser());
        }

        if (! $solicitacao->data_aprovacao) {
            abort(422, 'O pedido ainda não foi aprovado.');
        }

        if (! in_array($solicitacao->status, [
            SolicitacaoDocumento::STATUS_APROVADO,
            SolicitacaoDocumento::STATUS_PAGO,
        ], true)) {
            abort(422, 'Só é possível emitir documentos aprovados e pagos.');
        }

        if (! $solicitacao->prontoParaTratamento()) {
            abort(422, 'Só é possível emitir documentos aprovados e pagos.');
        }

        if ($solicitacao->emitidoPelaTutela() && $solicitacao->eEspelhoNaTutela()) {
            if ($solicitacao->estado_tutela !== 'solicitado') {
                abort(422, 'Este documento já não está pendente de emissão pela tutela.');
            }

            $emitirSolicitacao->handle($solicitacao);

            return back()->with('success', 'Documento gerado, emitido e colégio notificado para recolha.');
        }

        if ($solicitacao->emitidoPelaTutela() && $solicitacao->temTutelaExterna()) {
            abort(403, 'A emissão de documentos com tutela externa é exclusiva do instituto tutor.');
        }

        if (! $solicitacao->emitidoPelaTutela()) {
            if ($solicitacao->instituicao_aprovadora_id !== $solicitacao->instituicao_origem_id) {
                abort(422, 'Este pedido deve ser aprovado pela instituição de origem.');
            }
        }

        if ($solicitacao->data_emissao) {
            abort(422, 'Este documento já foi marcado como pronto.');
        }

        if ($solicitacao->emitidoPelaTutela() && $solicitacao->temTutelaExterna()) {
            if (! $solicitacao->instituicao_tutora_id || $solicitacao->instituicao_aprovadora_id !== $solicitacao->instituicao_tutora_id) {
                abort(422, 'Só é possível emitir documentos aprovados pela tutela.');
            }
        }

        $emitirSolicitacao->handle($solicitacao);

        return back()->with(
            'success',
            'A emissão do(a) '.$solicitacao->tipoLabel.' foi concluída. O PDF pode ser descarregado para o computador e o documento está disponível para levantamento na secretaria.'
        );
    }

    public function pdfEmitido(
        SolicitacaoDocumento $solicitacao,
        EmitirSolicitacaoDocumento $emitirSolicitacao,
    ): HttpResponse {
        $user = $this->tenantUser();
        $isStaff = $user?->hasAnyRole(['SuperAdmin', 'Director', 'Subdirector', 'Secretaria']) ?? false;
        $instituicaoId = $user?->instituicao_id;

        $podeVisualizar = $isStaff && match (true) {
            $solicitacao->eEspelhoNaTutela() => $user?->instituicao?->tipo === 'instituto'
                && $instituicaoId === $solicitacao->instituicao_tutora_id,
            $solicitacao->temTutelaExterna() => $user?->instituicao?->tipo === 'colegio'
                && $instituicaoId === $solicitacao->instituicao_origem_id
                && $solicitacao->emitidoPelaTutela(),
            default => $instituicaoId !== null
                && $instituicaoId === $solicitacao->instituicao_emissora_id,
        };

        abort_unless($podeVisualizar && $this->documentoFoiEmitido($solicitacao), 404);

        $filename = Str::slug($solicitacao->tipoLabel.'-'.$solicitacao->numero_processo).'.pdf';
        $pdf = $emitirSolicitacao->gerarPdf($solicitacao);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function devolverPelaTutela(Request $request, SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        $validated = $request->validate([
            'motivo' => ['required', 'string', 'max:2000'],
        ]);
        $user = $this->tenantUser();

        if (
            ! $solicitacao->eEspelhoNaTutela()
            || ! $solicitacao->emitidoPelaTutela()
            || $solicitacao->instituicao_tutora_id !== $user?->instituicao_id
            || $user?->instituicao?->tipo !== 'instituto'
            || ! $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])
        ) {
            abort(403, 'Sem permissão para devolver este documento.');
        }

        if ($solicitacao->estado_tutela !== 'solicitado') {
            abort(422, 'Só é possível devolver documentos ainda não emitidos.');
        }

        $solicitacao->devolverPelaTutela($validated['motivo']);

        return back()->with('success', 'Documento devolvido ao colégio para correcção.');
    }

    public function confirmarRecebimentoNoColegio(SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        $user = $this->tenantUser();

        if (
            ! $solicitacao->emitidoPelaTutela()
            || ! $solicitacao->temTutelaExterna()
            || $solicitacao->instituicao_origem_id !== $user?->instituicao_id
            || $user?->instituicao?->tipo !== 'colegio'
            || ! $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])
        ) {
            abort(403, 'Sem permissão para confirmar a recepção deste documento.');
        }

        if ($solicitacao->estado_tutela !== 'emitido') {
            abort(422, 'Só é possível confirmar a recepção de documentos emitidos pela tutela.');
        }

        $solicitacao->confirmarRecebimentoNoColegio();

        return back()->with('success', 'Recepção do documento confirmada.');
    }

    public function disponibilizarParaLevantamento(SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        $user = $this->tenantUser();

        if (
            ! $solicitacao->emitidoPelaTutela()
            || ! $solicitacao->temTutelaExterna()
            || $solicitacao->instituicao_origem_id !== $user?->instituicao_id
            || $user?->instituicao?->tipo !== 'colegio'
            || ! $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])
        ) {
            abort(403, 'Sem permissão para disponibilizar este documento.');
        }

        if ($solicitacao->estado_tutela !== 'recebido_colegio') {
            abort(422, 'O documento deve ser recebido no colégio antes de avisar o aluno.');
        }

        $solicitacao->disponibilizarParaLevantamento();

        return back()->with('success', 'Aluno notificado de que o documento está disponível.');
    }

    public function marcarComoLevantado(Request $request, SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        if (! $this->marcarComoLevantadoPermission($solicitacao)) {
            abort(403, 'Sem permissão para marcar como levantado.');
        }

        $documentoExternoDisponivel = $solicitacao->emitidoPelaTutela()
            && $solicitacao->temTutelaExterna()
            && $solicitacao->estado_tutela === 'disponivel';

        if (! $documentoExternoDisponivel && ! $solicitacao->data_emissao && $solicitacao->status !== 'pronto') {
            abort(422, 'Só é possível registar o levantamento depois de o documento estar pronto.');
        }

        if ($solicitacao->data_levantamento || $solicitacao->status === 'entregue') {
            return back()->with('info', 'O(A) '.$solicitacao->tipoLabel.' já se encontra registado(a) como levantado(a).');
        }

        $solicitacao->marcarComoLevantado($this->tenantUser());

        return back()->with(
            'success',
            'O levantamento do(a) '.$solicitacao->tipoLabel.' foi registado com sucesso. O processo considera-se, assim, concluído.'
        );
    }

    public function destroy(SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        if (! $this->deletePermission($solicitacao)) {
            abort(403, 'Sem permissão para eliminar.');
        }

        $solicitacao->delete();

        return back()->with('success', 'Pedido apagado com sucesso.');
    }

    // =======================================================================
    // AUTORIZAÇÃO
    // =======================================================================

    public function decidir(SolicitacaoDocumento $solicitacao): bool
    {
        $user = $this->tenantUser();
        if (! $user) {
            return false;
        }

        if ($user->hasRole('SuperAdmin')) {
            return true;
        }

        if (! $user->instituicao_id || ! $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])) {
            return false;
        }

        if ($solicitacao->emitidoPelaTutela()) {
            return $user->instituicao_id === $solicitacao->instituicao_origem_id
                && in_array($user->instituicao?->tipo, ['colegio', 'instituto'], true)
                && ! $solicitacao->eEspelhoNaTutela();
        }

        return $user->instituicao_id === $solicitacao->instituicao_origem_id;
    }

    public function marcarComoPago(SolicitacaoDocumento $solicitacao): bool
    {
        $user = $this->tenantUser();

        if (
            $user?->instituicao?->tipo === 'instituto'
            && (
                $user->instituicao_id !== $solicitacao->instituicao_origem_id
                || filled($solicitacao->tenant_origem_id)
            )
        ) {
            return false;
        }

        if ($solicitacao->emitidoPelaTutela()) {
            if (
                $solicitacao->temTutelaExterna()
                || $solicitacao->eEspelhoNaTutela()
                || $user?->instituicao?->tipo === 'colegio'
            ) {
                return false;
            }
        }

        return $this->podeGerirComoResponsavel($solicitacao);
    }

    public function marcarComoPronto(SolicitacaoDocumento $solicitacao): bool
    {
        if ($solicitacao->emitidoPelaTutela()) {
            $user = $this->tenantUser();

            if ($solicitacao->eEspelhoNaTutela()) {
                return $user?->instituicao?->tipo === 'instituto'
                    && $user->instituicao_id === $solicitacao->instituicao_tutora_id
                    && $solicitacao->estado_tutela === 'solicitado';
            }

            return ! $solicitacao->temTutelaExterna()
                && in_array($user?->instituicao?->tipo, ['colegio', 'instituto'], true)
                && $user->instituicao_id === $solicitacao->instituicao_origem_id;
        }

        return $this->podeGerirComoResponsavel($solicitacao);
    }

    public function marcarComoLevantadoPermission(SolicitacaoDocumento $solicitacao): bool
    {
        if (
            $solicitacao->emitidoPelaTutela()
            && $solicitacao->temTutelaExterna()
            && ! $solicitacao->eEspelhoNaTutela()
        ) {
            $user = $this->tenantUser();

            return $user?->instituicao?->tipo === 'colegio'
                && $user->instituicao_id === $solicitacao->instituicao_origem_id
                && $solicitacao->estado_tutela === 'disponivel';
        }

        return $this->podeGerirComoResponsavel($solicitacao);
    }

    public function deletePermission(SolicitacaoDocumento $solicitacao): bool
    {
        $user = $this->tenantUser();
        if (! $user) {
            return false;
        }

        $entregue = $solicitacao->status === SolicitacaoDocumento::STATUS_ENTREGUE
            || (bool) $solicitacao->data_levantamento;

        if ($user->hasRole('SuperAdmin')) {
            return true;
        }

        if ($user->hasRole('Aluno')) {
            return $entregue && $solicitacao->aluno_id === $user->aluno?->id;
        }

        if (! $user->instituicao_id || ! $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])) {
            return false;
        }

        return $entregue && $user->instituicao_id === $solicitacao->instituicaoResponsavelId();
    }

    /**
     * Regra comum a marcar como pago / pronto / levantado:
     * SuperAdmin, ou Director/Secretaria da instituição responsável.
     */
    private function podeGerirComoResponsavel(SolicitacaoDocumento $solicitacao): bool
    {
        $user = $this->tenantUser();
        if (! $user) {
            return false;
        }

        if ($user->hasRole('SuperAdmin')) {
            return true;
        }

        if (! $user->instituicao_id || ! $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])) {
            return false;
        }

        return $user->instituicao_id === $solicitacao->instituicaoResponsavelId();
    }

    private function garantirAcessoEmissao(?User $user): void
    {
        if ($user?->instituicao?->tipo === 'instituto') {
            return;
        }

        $temTutelaPropria = $user?->instituicao?->tipo === 'colegio'
            && CursoTutelado::query()
                ->where('tipo_tutela', 'propria')
                ->whereHas(
                    'instituicaoCurso',
                    fn (Builder $query) => $query->where('instituicao_id', $user->instituicao_id)
                )
                ->exists();

        abort_unless(
            $temTutelaPropria,
            403,
            'A emissão directa de documentos só está disponível para instituições com tutela própria.'
        );
    }

    // =======================================================================
    // REGRAS DE BLOQUEIO
    // =======================================================================

    private function verificarBloqueioSolicitacao($aluno, string $tipoDocumento): ?array
    {
        $emCurso = $aluno->solicitacoesDocumentos()
            ->where('tipo_documento', $tipoDocumento)
            ->whereNotIn('status', ['entregue', 'rejeitado'])
            ->exists();

        if ($emCurso) {
            return [
                'motivo' => 'em_curso',
                'mensagem' => 'Já tem uma solicitação deste tipo de documento em curso. Aguarde a conclusão do processo (levantamento ou rejeição) antes de solicitar novamente.',
                'disponivel_em' => null,
            ];
        }

        // Removido: regra de prazo/cooldown configurável. Mantém-se apenas o bloqueio
        // que impede nova solicitação do mesmo tipo enquanto existir uma em curso.
        return null;
    }

    // =======================================================================
    // CONTEXTO E GUARDAS
    // =======================================================================

    /**
     * Turma, curso, classe e ano lectivo actuais do aluno.
     */
    private function contextoAcademico($aluno): array
    {
        $turma = $aluno?->turmaActual()->first() ?? $aluno?->turmas()->orderByDesc('created_at')->first();
        $cursoClasseTurno = $turma?->cursoClasseTurno ?? $aluno?->inscricao?->cursoClasseTurno;
        $cursoTutelado = $cursoClasseTurno?->cursoClasse?->cursoTutelado;

        return [
            'turma' => $turma,
            'curso_tutelado' => $cursoTutelado,
            'curso' => $cursoTutelado?->instituicaoCurso?->curso,
            'classe' => $cursoClasseTurno?->cursoClasse?->classe,
            'ano_lectivo' => $turma?->anoLectivo ?? $aluno?->inscricao?->anoLectivo,
        ];
    }

    private function abortSeAlunoOuCandidato(?User $user): void
    {
        if ((optional($user)->hasRole('Aluno') ?? false) || (optional($user)->hasRole('Candidato') ?? false)) {
            abort(403, 'Sem permissão para aceder a esta área.');
        }
    }

    // =======================================================================
    // FILTROS
    // =======================================================================

    /**
     * Histórico: apenas estados finais (rejeitado / entregue).
     * Predefinido: apenas pedidos em curso.
     */
    private function filtrarPorModo($query, bool $modoHistorico): void
    {
        if ($modoHistorico) {
            $query->where(function (Builder $query): void {
                $query->whereIn('status', ['rejeitado', 'entregue'])
                    ->orWhere(function (Builder $query): void {
                        $query->whereIn('tipo_documento', SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA)
                            ->where('estado_tutela', 'entregue');
                    })
                    ->orWhereNotNull('data_levantamento');
            });
        } else {
            $query->whereNotIn('status', ['entregue', 'rejeitado'])
                ->whereNull('data_levantamento')
                ->where(function (Builder $query): void {
                    $query->whereNotIn('tipo_documento', SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA)
                        ->orWhereNull('estado_tutela')
                        ->orWhere('estado_tutela', '!=', 'entregue');
                });
        }
    }

    // =======================================================================
    // MAPEADORES (formato enviado às páginas / JSON)
    // =======================================================================

    /**
     * Campos comuns a todas as listagens.
     */
    private function relacoesCursoSolicitacao(): array
    {
        return [
            'cursoTutelado.instituicaoCurso.curso',
            'cursoTuteladoShared:id,curso_nome',
        ];
    }

    private function resolverCursoTuteladoLegado(EloquentCollection $solicitacoes): void
    {
        $pedidosLegados = $solicitacoes->filter(
            fn (SolicitacaoDocumento $solicitacao): bool => blank($solicitacao->curso_tutelado_id)
                && blank($solicitacao->tenant_origem_id)
                && filled($solicitacao->curso_id)
                && filled($solicitacao->instituicao_origem_id)
        );

        if ($pedidosLegados->isEmpty()) {
            return;
        }

        $cursosTutelados = CursoTutelado::query()
            ->with([
                'instituicaoCurso.curso',
                'cursoTuteladoShared:id,curso_nome',
            ])
            ->whereHas('instituicaoCurso', fn (Builder $query) => $query
                ->whereIn('instituicao_id', $pedidosLegados->pluck('instituicao_origem_id')->unique())
                ->whereIn('curso_id', $pedidosLegados->pluck('curso_id')->unique()))
            ->get()
            ->groupBy(fn (CursoTutelado $cursoTutelado): string => implode(':', [
                $cursoTutelado->instituicaoCurso?->instituicao_id,
                $cursoTutelado->instituicaoCurso?->curso_id,
            ]));

        foreach ($pedidosLegados as $solicitacao) {
            $chave = implode(':', [
                $solicitacao->instituicao_origem_id,
                $solicitacao->curso_id,
            ]);
            $correspondencias = $cursosTutelados->get($chave, collect());

            if ($correspondencias->count() !== 1) {
                continue;
            }

            $cursoTutelado = $correspondencias->first();
            $solicitacao->setAttribute('curso_tutelado_id', $cursoTutelado->id);
            $solicitacao->setRelation('cursoTutelado', $cursoTutelado);
        }
    }

    private function nomeCursoSolicitacao(SolicitacaoDocumento $solicitacao): ?string
    {
        return $solicitacao->cursoTuteladoShared?->curso_nome
            ?? $solicitacao->cursoTutelado?->instituicaoCurso?->curso?->nome;
    }

    private function camposBase(SolicitacaoDocumento $solicitacao): array
    {
        return [
            'id' => $solicitacao->id,
            'tipo_documento' => $solicitacao->tipo_documento,
            'tipo_label' => $solicitacao->tipoLabel,
            'motivo' => $solicitacao->motivo,
            'observacoes' => $solicitacao->observacoes,
            'status' => $solicitacao->status,
            'responsavel_instituicao_id' => $solicitacao->instituicaoResponsavelId(),
            'instituicao_tutora_id' => $solicitacao->instituicao_tutora_id,
            'estado_pagamento' => $solicitacao->estado_pagamento ?? 'pendente',
            'pagamento_pendente' => $solicitacao->data_aprovacao !== null
                && $solicitacao->status === SolicitacaoDocumento::STATUS_APROVADO
                && ! $solicitacao->pagamentoConfirmado(),
            'tenant_origem_id' => $solicitacao->tenant_origem_id,
            'curso_tutelado_id' => $solicitacao->curso_tutelado_id,
            'curso_tutelado_shared_id' => $solicitacao->curso_tutelado_shared_id,
            'curso_id' => $solicitacao->curso_id,
            'curso_nome' => $this->nomeCursoSolicitacao($solicitacao),
            'tutela_externa' => $solicitacao->emitidoPelaTutela() && $solicitacao->temTutelaExterna(),
            'e_espelho_tutela' => $solicitacao->eEspelhoNaTutela(),
            'pedido_tutelado' => $solicitacao->eEspelhoNaTutela()
                || (
                    $solicitacao->instituicao_origem_id
                    && $solicitacao->instituicao_tutora_id
                    && $solicitacao->instituicao_origem_id !== $solicitacao->instituicao_tutora_id
                ),
            'data_aprovacao' => $solicitacao->data_aprovacao?->format('d/m/Y H:i'),
            'estado_tutela' => $solicitacao->estado_tutela,
            'motivo_devolucao_tutela' => $solicitacao->motivo_devolucao_tutela,
            'data_recebimento_colegio' => $solicitacao->data_recebimento_colegio?->format('d/m/Y H:i'),
            'data_pagamento_confirmado' => $solicitacao->data_pagamento_confirmado?->format('d/m/Y H:i'),
            'data_emissao' => $solicitacao->data_emissao?->format('d/m/Y H:i'),
            'documento_gerado' => (bool) $solicitacao->data_emissao,
            'data_levantamento' => $solicitacao->data_levantamento?->format('d/m/Y H:i'),
            'created_at' => $solicitacao->created_at?->format('d/m/Y H:i'),
            'created_at_iso' => $solicitacao->created_at?->toIso8601String(),
            'fluxo_status' => $solicitacao->fluxo_status,
        ];
    }

    private function consultaParaEmissao(?string $instituicaoId): Builder
    {
        $query = SolicitacaoDocumento::query();

        if (blank($instituicaoId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->with([
                ...$this->relacoesCursoSolicitacao(),
                'aluno.user',
                'instituicaoOrigem:id,nome',
            ])
            ->where(function (Builder $query) use ($instituicaoId): void {
                $query->where('instituicao_emissora_id', $instituicaoId)
                    ->orWhere(function (Builder $query) use ($instituicaoId): void {
                        $query->whereIn('tipo_documento', SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA)
                            ->where('instituicao_tutora_id', $instituicaoId);
                    });
            });
    }

    /**
     * Identificação do processo e do aluno (listagens institucionais).
     */
    private function camposAluno(SolicitacaoDocumento $solicitacao): array
    {
        return [
            'numero_processo' => $solicitacao->numero_processo_origem
                ?? $solicitacao->aluno?->numero_processo
                ?? $solicitacao->numero_processo,
            'aluno' => $solicitacao->aluno_nome_snapshot
                ?? $solicitacao->aluno?->user?->nome,
            'numero_estudante' => $solicitacao->numero_estudante_snapshot
                ?? $solicitacao->aluno?->user?->numero_estudante,
        ];
    }

    private function camposPermissoes(SolicitacaoDocumento $solicitacao, bool $comDelete): array
    {
        $permissoes = [
            'can_decidir' => $this->decidir($solicitacao)
                && $this->decisaoDisponivel($solicitacao),
            'can_marcar_pago' => $this->marcarComoPago($solicitacao)
                && $solicitacao->status === SolicitacaoDocumento::STATUS_APROVADO
                && ! $solicitacao->pagamentoConfirmado(),
            'can_marcar_pronto' => $this->marcarComoPronto($solicitacao)
                && $solicitacao->prontoParaTratamento()
                && ! $solicitacao->data_emissao,
            'can_marcar_levantado' => $this->marcarComoLevantadoPermission($solicitacao),
        ];

        if ($comDelete) {
            $permissoes['can_delete'] = $this->deletePermission($solicitacao);
        }

        return $permissoes;
    }

    private function decisaoDisponivel(SolicitacaoDocumento $solicitacao): bool
    {
        return $solicitacao->data_aprovacao === null
            && in_array($solicitacao->status, [
                SolicitacaoDocumento::STATUS_PENDENTE,
                SolicitacaoDocumento::STATUS_PAGO,
            ], true);
    }

    private function mapearParaAluno(SolicitacaoDocumento $solicitacao): array
    {
        $statusAluno = $this->estadoVisivelAoAluno($solicitacao);

        return [
            'id' => $solicitacao->id,
            'tipo_documento' => $solicitacao->tipo_documento,
            'tipo_label' => $solicitacao->tipoLabel,
            'motivo' => $solicitacao->motivo,
            'observacoes' => $solicitacao->observacoes,
            'status' => $statusAluno,
            'fluxo_status' => $statusAluno,
            'estado_pagamento' => $solicitacao->estado_pagamento ?? 'pendente',
            'curso_nome' => $this->nomeCursoSolicitacao($solicitacao),
            'data_aprovacao' => $solicitacao->data_aprovacao?->format('d/m/Y H:i'),
            'data_pagamento_confirmado' => $solicitacao->data_pagamento_confirmado?->format('d/m/Y H:i'),
            'numero_processo' => $solicitacao->numero_processo,
            'created_at' => $solicitacao->created_at?->format('d/m/Y H:i'),
            'can_delete' => $this->deletePermission($solicitacao),
        ];
    }

    private function estadoVisivelAoAluno(SolicitacaoDocumento $solicitacao): string
    {
        if ($solicitacao->status === SolicitacaoDocumento::STATUS_REJEITADO) {
            return SolicitacaoDocumento::STATUS_REJEITADO;
        }

        if ($solicitacao->status === SolicitacaoDocumento::STATUS_ENTREGUE || $solicitacao->data_levantamento) {
            return SolicitacaoDocumento::STATUS_ENTREGUE;
        }

        if ($solicitacao->emitidoPelaTutela() && $solicitacao->estado_tutela === 'entregue') {
            return SolicitacaoDocumento::STATUS_ENTREGUE;
        }

        if ($solicitacao->emitidoPelaTutela() && $solicitacao->temTutelaExterna()) {
            if ($solicitacao->estado_tutela === 'disponivel') {
                return SolicitacaoDocumento::STATUS_PRONTO;
            }

            if (
                $solicitacao->data_encaminhamento
                || in_array($solicitacao->estado_tutela, ['solicitado', 'emitido', 'devolvido', 'recebido_colegio'], true)
            ) {
                return 'em_preparacao';
            }
        }

        if ($solicitacao->status === SolicitacaoDocumento::STATUS_PRONTO || $solicitacao->data_emissao) {
            return SolicitacaoDocumento::STATUS_PRONTO;
        }

        if ($solicitacao->data_aprovacao || $solicitacao->status === SolicitacaoDocumento::STATUS_APROVADO) {
            return SolicitacaoDocumento::STATUS_APROVADO;
        }

        return SolicitacaoDocumento::STATUS_PENDENTE;
    }

    private function mapearParaColegio(SolicitacaoDocumento $solicitacao): array
    {
        return $this->camposBase($solicitacao)
            + $this->camposAluno($solicitacao)
            + [
                'encaminhado_para_tutela' => $solicitacao->encaminhado_para_tutela,
                'encaminhado_em' => $solicitacao->data_encaminhamento?->format('d/m/Y H:i'),
                'aluno_id' => $solicitacao->aluno_id,
                'pdf_url' => $this->pdfUrl($solicitacao),
            ]
            + $this->camposPermissoes($solicitacao, true);
    }

    private function mapearParaTutela(SolicitacaoDocumento $solicitacao, string $origemPadrao): array
    {
        return $this->camposBase($solicitacao)
            + $this->camposAluno($solicitacao)
            + [
                'aluno_id' => $solicitacao->aluno_id,
                'encaminhado_para_tutela' => $solicitacao->encaminhado_para_tutela,
                'origem' => $solicitacao->instituicao_origem_nome_snapshot
                    ?? $solicitacao->instituicaoOrigem?->nome
                    ?? $origemPadrao,
                'pdf_url' => $this->pdfUrl($solicitacao),
            ]
            + $this->camposPermissoes($solicitacao, true);
    }

    private function mapearParaEmissao(SolicitacaoDocumento $solicitacao): array
    {
        return $this->camposBase($solicitacao)
            + $this->camposAluno($solicitacao)
            + [
                'aluno_id' => $solicitacao->aluno_id,
                'origem' => $solicitacao->instituicao_origem_nome_snapshot
                    ?? $solicitacao->instituicaoOrigem?->nome
                    ?? 'Instituição de origem',
                'pdf_url' => $this->pdfUrl($solicitacao),
            ]
            + $this->camposPermissoes($solicitacao, true);
    }

    /**
     * @return array{
     *     instituicoes: list<array{id: string, nome: string}>,
     *     cursos: list<array{id: string, tenant_id: string, nome: string}>
     * }
     */
    private function opcoesTutelaParaFiltro(): array
    {
        $tenantTutorId = (string) tenancy()->tenant?->getTenantKey();

        if ($tenantTutorId === '') {
            return ['instituicoes' => [], 'cursos' => []];
        }

        $cursos = CursoTuteladoShared::query()
            ->where('tenant_tutor_id', $tenantTutorId)
            ->where('status', TutelaStatus::ACTIVO)
            ->orderBy('curso_nome')
            ->get(['id', 'tenant_tutelado_id', 'curso_nome']);
        $tenants = Tenant::query()
            ->whereIn('id', $cursos->pluck('tenant_tutelado_id')->unique())
            ->orderBy('instituicao_nome')
            ->get(['id', 'instituicao_nome'])
            ->map(fn (Tenant $tenant): array => [
                'id' => (string) $tenant->getKey(),
                'nome' => $tenant->instituicao_nome ?? 'Instituição tutelada',
            ])
            ->all();

        return [
            'instituicoes' => $tenants,
            'cursos' => $cursos
                ->map(fn (CursoTuteladoShared $curso): array => [
                    'id' => (string) $curso->getKey(),
                    'tenant_id' => (string) $curso->tenant_tutelado_id,
                    'nome' => $curso->curso_nome,
                ])
                ->all(),
        ];
    }

    /**
     * @return list<array{id: string, nome: string}>
     */
    private function cursosInstituicaoParaFiltro(?string $instituicaoId): array
    {
        if (blank($instituicaoId)) {
            return [];
        }

        return CursoTutelado::query()
            ->with([
                'instituicaoCurso.curso:id,nome',
                'cursoTuteladoShared:id,curso_nome',
            ])
            ->whereHas(
                'instituicaoCurso',
                fn (Builder $query) => $query->where('instituicao_id', $instituicaoId)
            )
            ->get()
            ->map(function (CursoTutelado $cursoTutelado): ?array {
                $nome = $cursoTutelado->cursoTuteladoShared?->curso_nome
                    ?? $cursoTutelado->instituicaoCurso?->curso?->nome;

                if (blank($nome)) {
                    return null;
                }

                return [
                    'id' => (string) $cursoTutelado->id,
                    'nome' => $nome,
                ];
            })
            ->filter()
            ->unique('nome')
            ->values()
            ->all();
    }

    private function pdfUrl(SolicitacaoDocumento $solicitacao): ?string
    {
        return $this->documentoFoiEmitido($solicitacao)
            ? route('tenant.dashboard.solicitacoes-documentos.pdf', $solicitacao)
            : null;
    }

    private function documentoFoiEmitido(SolicitacaoDocumento $solicitacao): bool
    {
        if ($solicitacao->emitidoPelaTutela() && $solicitacao->temTutelaExterna()) {
            return in_array($solicitacao->estado_tutela, [
                'emitido',
                'recebido_colegio',
                'disponivel',
                'entregue',
            ], true);
        }

        return (bool) $solicitacao->data_emissao;
    }

    // =======================================================================
    // UTILITÁRIOS
    // =======================================================================

    private function tenantUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::guard('tenant')->user();

        return $user;
    }
}
