<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TipoDocumentoCodigo;
use App\Actions\Tenant\SolicitacaoDocumento\EmitirSolicitacaoDocumento;
use App\Actions\Tenant\SolicitacaoDocumento\EncaminharCertificadosParaTutela;
use App\Actions\Tenant\SolicitacaoDocumento\SolicitarCertificadoTutela;
use App\Enums\TutelaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreSolicitacaoDocumentoRequest;
use App\Http\Requests\Tenant\StoreSolicitacaoTutelaRequest;
use App\Models\Central\AnoLectivo;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Central\TipoDocumento;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\User;
use App\Services\Tenant\CertificadosEmissaoService;
use App\Services\Tenant\DocumentosNavigationService;
use App\Services\Tenant\ElegibilidadeDocumentoService;
use App\Services\Tenant\SolicitacaoDocumento\EnviarCertificadoParaTutela;
use App\Services\Tenant\VerificadorPropinaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Process\Process;

class SolicitacaoDocumentoController extends Controller
{
    public function __construct(
        private readonly DocumentosNavigationService $documentosNavigation,
        private readonly VerificadorPropinaService $verificadorPropina,
        private readonly ElegibilidadeDocumentoService $elegibilidade,
    ) {}

    // =======================================================================
    // ALUNO
    // =======================================================================

    /** Página do aluno – lista todas as suas solicitações. */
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

        $elegibilidade = $this->elegibilidade;
        $bloqueioCertificado = $aluno
            ? $elegibilidade->motivoBloqueioCertificado($aluno)
            : 'Não foi possível identificar os dados académicos do aluno.';
        $podeCertificado = $bloqueioCertificado === null;

        $tipos = TipoDocumento::query()
            ->where('ativo', true)
            ->whereIn('codigo', SolicitacaoDocumento::tiposSuportados())
            ->when(! $podeCertificado, fn (Builder $query) => $query->where('codigo', '!=', TipoDocumentoCodigo::CERTIFICADO->value))
            ->orderBy('nome')
            ->get(['codigo', 'nome', 'categoria'])
            ->map(fn ($tipo): array => [
                'value' => $tipo->codigo,
                'label' => $tipo->nome,
                'categoria' => $tipo->categoria,
            ])
            ->all();

        $solicitacoesQuery = $aluno
            ? $aluno->solicitacoesDocumentos()
            : null;

        if ($solicitacoesQuery) {
            $solicitacoesQuery->with($this->relacoesCursoSolicitacao());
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

        if ($bloqueioCertificado) {
            $bloqueiosTipo[TipoDocumentoCodigo::CERTIFICADO->value] = ['mensagem' => $bloqueioCertificado];
        }

        if ($classesDisponiveis === []) {
            $bloqueiosTipo[TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value] = [
                'mensagem' => 'Não há uma turma do aluno numa classe concluída disponível para emitir a declaração com notas.',
            ];
        }

        $pendenciasAluno = $aluno
            ? $this->verificadorPropina->pendenciasDoAluno($aluno)
            : [];

        return Inertia::render('tenant/solicitacoes-documentos/aluno/index', [
            'solicitacoes' => $solicitacoes,
            'tem_dividas_pendentes' => $pendenciasAluno !== [],
            'total_dividas_pendentes' => count($pendenciasAluno),
            'tipos' => $tipos,
            'classes_disponiveis' => $classesDisponiveis,
            'pode_certificado' => $podeCertificado,
            'bloqueios_tipo' => $bloqueiosTipo,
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

        [
            'turma' => $turmaAtual,
            'curso_tutelado' => $cursoTutelado,
            'curso' => $cursoAtual,
            'classe' => $classeAtual,
            'ano_lectivo' => $anoLectivoAtual,
        ] = $this->contextoAcademico($aluno);

        $emitidoPelaTutela = in_array(
            $validated['tipo_documento'],
            SolicitacaoDocumento::tiposEmitidosPelaTutela(),
            true,
        );
        $contextoTutela = $emitidoPelaTutela
            ? $this->elegibilidade->contextoCertificado($aluno, $validated['tipo_documento'])
            : null;

        $validated['curso_id'] = $cursoAtual?->id;
        $validated['turma_id'] = $turmaAtual?->id;
        $validated['classe_id'] = $validated['tipo_documento'] === TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value
            ? $validated['classe_id']
            : $classeAtual?->id;
        $validated['ano_lectivo_id'] = $anoLectivoAtual?->id;

        $instituicaoOrigem = $aluno->instituicao_id ?? $request->user('tenant')?->instituicao_id;

        if ($emitidoPelaTutela && ! $contextoTutela && $instituicaoOrigem) {
            $instituicaoOrigemModelo = $request->user('tenant')?->instituicao
                ?? Instituicao::query()->find($instituicaoOrigem);

            if ($instituicaoOrigemModelo?->tipo === 'colegio') {
                $contextoTutela = [
                    'tenant_tutor_id' => null,
                    'curso_tutelado_shared_id' => null,
                    'instituicao_tutora_id' => (string) $instituicaoOrigem,
                    'tutela_externa' => false,
                ];
            }
        }

        if ($emitidoPelaTutela && ! $contextoTutela) {
            abort(422, 'O curso tutelado não tem uma instituição tutora activa autorizada a emitir este documento.');
        }

        $instituicaoTutora = $emitidoPelaTutela
            ? $contextoTutela['instituicao_tutora_id']
            : $cursoTutelado?->instituicao_tutora_id;
        $instituicaoEmissora = $emitidoPelaTutela
            ? $contextoTutela['instituicao_tutora_id']
            : $instituicaoOrigem;

        $solicitacao = DB::transaction(function () use (
            $aluno,
            $validated,
            $cursoTutelado,
            $instituicaoOrigem,
            $instituicaoTutora,
            $contextoTutela,
            $instituicaoEmissora,
        ): ?SolicitacaoDocumento {
            $aluno->newQuery()
                ->whereKey($aluno->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($this->verificarBloqueioSolicitacao($aluno, $validated['tipo_documento'])) {
                return null;
            }

            return SolicitacaoDocumento::create([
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
        });

        if (! $solicitacao) {
            return redirect()->route('tenant.dashboard.solicitacoes-documentos.index')
                ->with('info', 'Este pedido já foi registado. Consulte a lista dos seus pedidos.');
        }

        $pendenciasAluno = $this->verificadorPropina->pendenciasDoAluno($aluno);

        $dadosDivida = $pendenciasAluno !== [] ? [
            'tipo_documento' => $solicitacao->tipoLabel,
            'total_pendencias' => count($pendenciasAluno),
            'aluno_id' => $aluno->id,
            'solicitacao_documento_id' => $solicitacao->id,
        ] : null;

        if ($dadosDivida) {
            Inertia::flash('solicitacao_documento_divida', $dadosDivida);
        }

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
    public function colegioIndex(Request $request, CertificadosEmissaoService $certificadosEmissao): Response|RedirectResponse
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
        $alunosElegiveisTutela = $certificadosEmissao->matriculasElegiveisParaTutela($user);
        $urlListaPedidos = route('tenant.dashboard.solicitacoes-documentos.colegio.index');
        $urlNovoPedido = route('tenant.dashboard.solicitacoes-documentos.colegio.index', [
            'modo' => 'novo-pedido-tutela',
        ]);

        if ($request->query('modo') === 'novo-pedido-tutela') {
            return Inertia::render('tenant/solicitacoes-documentos/colegio/novo-pedido', [
                'alunos_elegiveis_tutela' => $alunosElegiveisTutela,
                'navegacao_documentos' => $this->documentosNavigation->links($user, 'colegio'),
                'url_lista_pedidos' => $urlListaPedidos,
            ]);
        }

        $solicitacoes = SolicitacaoDocumento::query()
            ->where('instituicao_origem_id', $instituicaoId)
            ->with($this->relacoesCursoSolicitacao())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaColegio($solicitacao));

        return Inertia::render('tenant/solicitacoes-documentos/colegio/index', [
            'solicitacoes' => $solicitacoes,
            'anos_lectivos' => AnoLectivo::query()
                ->select('id', 'nome')
                ->orderByDesc('data_inicio')
                ->get(),
            'url_novo_pedido' => $urlNovoPedido,
            'instituicao_id' => $instituicaoId,
            'navegacao_documentos' => $this->documentosNavigation->links($user, 'colegio'),
        ]);
    }

    public function solicitarCertificadoTutela(
        StoreSolicitacaoTutelaRequest $request,
        SolicitarCertificadoTutela $solicitarCertificado,
    ): RedirectResponse {
        $user = $this->tenantUser();

        if (! $user || $user->instituicao?->tipo !== 'colegio') {
            abort(403);
        }

        $turmaAlunoIds = $request->validated('turma_aluno_ids');

        foreach ($turmaAlunoIds as $turmaAlunoId) {
            $solicitarCertificado->handle(
                $user,
                $turmaAlunoId,
                $request->validated('motivo'),
            );
        }

        $quantidade = count($turmaAlunoIds);
        $mensagem = $quantidade === 1
            ? 'Solicitação enviada directamente à tutela. O instituto já pode acompanhá-la.'
            : $quantidade.' solicitações enviadas directamente à tutela. O instituto já pode acompanhá-las.';

        return redirect()->route('tenant.dashboard.solicitacoes-documentos.colegio.index')
            ->with('success', $mensagem);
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

        if (! $solicitacao->temTutelaExterna()) {
            abort(422, 'Só é possível encaminhar pedidos com uma instituição tutora externa.');
        }

        if (
            $solicitacao->status === SolicitacaoDocumento::STATUS_REJEITADO
            || $solicitacao->status === SolicitacaoDocumento::STATUS_ENTREGUE
            || $solicitacao->data_levantamento
        ) {
            abort(422, 'Não é possível enviar um pedido rejeitado ou já entregue à tutela.');
        }

        if (
            $solicitacao->estado_tutela !== 'devolvido'
            && (
                $solicitacao->data_encaminhamento
                || $solicitacao->solicitacao_tutora_id
                || $solicitacao->estado_tutela !== null
            )
        ) {
            return back()->with('info', 'Este pedido já foi encaminhado para a instituição tutora.');
        }

        if (! $enviarCertificado->handle($solicitacao, exigirAprovadoEPago: false)) {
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

    /** Página da tutela com todos os pedidos encaminhados. */
    public function tutelaIndex(): Response
    {
        $user = $this->tenantUser();

        $this->abortSeAlunoOuCandidato($user);

        $instituicao = $user?->instituicao;
        if (! $instituicao || $instituicao->tipo !== 'instituto') {
            abort(403, 'Acesso apenas para institutos.');
        }

        $instituicaoId = $instituicao->id;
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
            ->where('status', '!=', SolicitacaoDocumento::STATUS_REJEITADO)
            ->whereNotNull('data_encaminhamento')
            ->whereIn('estado_tutela', ['solicitado', 'emitido', 'devolvido']);

        $solicitacoesTuteladas = $queryTuteladas
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (SolicitacaoDocumento $solicitacao) => $this->mapearParaTutela($solicitacao, 'Colégio'));

        $opcoesTutela = $this->opcoesTutelaParaFiltro();

        return Inertia::render('tenant/solicitacoes-documentos/tutela/index', [
            'solicitacoes_tuteladas' => $solicitacoesTuteladas,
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

        $instituicaoId = $user?->instituicao_id;

        $solicitacoes = $this->consultaParaEmissao($user?->instituicao_id)
            ->orderByDesc('created_at')
            ->get();

        $this->resolverCursoTuteladoLegado($solicitacoes);

        $solicitacoes = $solicitacoes
            ->when(
                $user?->instituicao?->tipo === 'colegio',
                fn (EloquentCollection $colecao): EloquentCollection => $colecao->filter(function (SolicitacaoDocumento $solicitacao): bool {
                    if ($solicitacao->tipo_documento !== TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value) {
                        return true;
                    }

                    return $this->elegibilidade->solicitacaoTemCursoComTutelaPropria($solicitacao);
                }),
            )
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

        $request->validate([
            'decisao' => 'required|in:aprovado,rejeitado',
        ]);

        if (
            $request->decisao === 'rejeitado'
            && in_array($solicitacao->estado_tutela, [
                'emitido',
                'recebido_colegio',
                'disponivel',
                'entregue',
            ], true)
        ) {
            abort(422, 'O documento já foi emitido pela tutela; não é possível rejeitar este pedido.');
        }

        if (! $this->decisaoDisponivel($solicitacao)) {
            abort(422, 'Só é possível decidir pedidos pendentes ou pagos ainda não aprovados.');
        }

        if ($request->decisao === 'aprovado') {
            if (! $solicitacao->pagamentoConfirmado()) {
                throw ValidationException::withMessages([
                    'decisao' => 'Registe o pagamento antes de aprovar este pedido.',
                ]);
            }

            $bloqueio = $this->elegibilidade->bloqueioAprovacao($solicitacao);

            if ($bloqueio) {
                throw ValidationException::withMessages(['decisao' => $bloqueio]);
            }

            $solicitacao->aprovar(
                instituicaoAprovadoraId: $this->tenantUser()->instituicao_id,
                observacoes: $request->input('observacoes')
            );
            $mensagem = 'Pedido aprovado com sucesso.';
        } else {
            if ($solicitacao->estado_tutela === 'solicitado') {
                $tenantOrigemId = (string) tenancy()->tenant?->getTenantKey();

                if (
                    filled($tenantOrigemId)
                    && filled($solicitacao->tenant_tutor_id)
                    && filled($solicitacao->solicitacao_tutora_id)
                ) {
                    $tenantTutor = Tenant::query()->findOrFail($solicitacao->tenant_tutor_id);
                    $tenantTutor->runSafely(function () use ($solicitacao, $tenantOrigemId): void {
                        SolicitacaoDocumento::query()
                            ->whereKey($solicitacao->solicitacao_tutora_id)
                            ->where('tenant_origem_id', $tenantOrigemId)
                            ->where('solicitacao_origem_id', $solicitacao->getKey())
                            ->delete();
                    });
                }

                $solicitacao->forceFill([
                    'data_encaminhamento' => null,
                    'estado_tutela' => null,
                    'solicitacao_tutora_id' => null,
                ])->save();
            }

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

        if (! in_array($solicitacao->status, [
            SolicitacaoDocumento::STATUS_PENDENTE,
            SolicitacaoDocumento::STATUS_APROVADO,
            SolicitacaoDocumento::STATUS_PAGO,
        ], true)) {
            abort(422, 'Só é possível registar o pagamento de pedidos ainda não finalizados.');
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
        $mensagem = $this->processarEmissao($solicitacao, $emitirSolicitacao);

        return back()->with('success', $mensagem);
    }

    public function emitirSelecionados(
        Request $request,
        EmitirSolicitacaoDocumento $emitirSolicitacao,
    ): RedirectResponse {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['required', 'uuid', 'distinct', 'exists:solicitacoes_documentos,id'],
        ])['ids'];

        $this->garantirAcessoEmissao($this->tenantUser());

        $solicitacoes = SolicitacaoDocumento::query()
            ->whereKey($ids)
            ->get()
            ->keyBy(fn (SolicitacaoDocumento $solicitacao): string => (string) $solicitacao->getKey());

        if ($solicitacoes->count() !== count($ids)) {
            abort(404);
        }

        foreach ($ids as $id) {
            if (! $this->marcarComoPronto($solicitacoes->get((string) $id))) {
                abort(403, 'Sem permissão para emitir um ou mais documentos seleccionados.');
            }
        }

        $emitidas = 0;
        $falhas = 0;

        foreach ($ids as $id) {
            try {
                $this->processarEmissao($solicitacoes->get((string) $id), $emitirSolicitacao);
                $emitidas++;
            } catch (ValidationException|HttpExceptionInterface $exception) {
                if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() !== 422) {
                    throw $exception;
                }

                $falhas++;
            }
        }

        if ($emitidas === 0) {
            return back()->withErrors([
                'emissao' => 'Nenhum documento seleccionado pôde ser emitido. Actualize a lista e tente novamente.',
            ]);
        }

        if ($falhas > 0) {
            return back()->withErrors([
                'emissao' => $emitidas.' documento(s) emitido(s); '.$falhas.' não puderam ser emitidos. Actualize a lista e verifique-os.',
            ]);
        }

        return back()->with('success', $emitidas.' documento(s) emitido(s) com sucesso.');
    }

    private function processarEmissao(
        SolicitacaoDocumento $solicitacao,
        EmitirSolicitacaoDocumento $emitirSolicitacao,
    ): string {
        if (! $this->marcarComoPronto($solicitacao)) {
            abort(403, 'Sem permissão para marcar como pronto.');
        }

        if ($solicitacao->emitidoPelaTutela()) {
            $this->garantirAcessoEmissao($this->tenantUser());
        }

        $pedidoDirecto = $solicitacao->pedidoDirectoDoColegio();

        if ($pedidoDirecto) {
            if ($solicitacao->estado_tutela !== 'solicitado' || $solicitacao->data_emissao) {
                abort(422, 'Este pedido directo já não está pendente de emissão.');
            }
        } else {
            if (! $solicitacao->data_aprovacao) {
                abort(422, 'O pedido ainda não foi aprovado.');
            }

            if (! in_array($solicitacao->status, [
                SolicitacaoDocumento::STATUS_APROVADO,
                SolicitacaoDocumento::STATUS_PAGO,
            ], true) || ! $solicitacao->prontoParaTratamento()) {
                abort(422, 'Só é possível emitir documentos aprovados e pagos.');
            }
        }

        if ($solicitacao->emitidoPelaTutela() && $solicitacao->eEspelhoNaTutela()) {
            if ($solicitacao->estado_tutela !== 'solicitado') {
                abort(422, 'Este documento já não está pendente de emissão pela tutela.');
            }

            $emitirSolicitacao->handle($solicitacao);

            return 'Documento gerado, emitido e colégio notificado para recolha.';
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

        return 'A emissão do(a) '.$solicitacao->tipoLabel.' foi concluída. O PDF pode ser descarregado para o computador e o documento está disponível para levantamento na secretaria.';
    }

    private function podeVisualizarPdf(SolicitacaoDocumento $solicitacao): bool
    {
        $user = $this->tenantUser();
        $isStaff = $user?->hasAnyRole(['SuperAdmin', 'Director', 'Subdirector', 'Secretaria']) ?? false;
        $instituicaoId = $user?->instituicao_id;

        return $isStaff && match (true) {
            $solicitacao->eEspelhoNaTutela() => $user?->instituicao?->tipo === 'instituto'
                && $instituicaoId === $solicitacao->instituicao_tutora_id,
            $solicitacao->temTutelaExterna() => $user?->instituicao?->tipo === 'instituto'
                && $instituicaoId === $solicitacao->instituicao_tutora_id
                && $solicitacao->emitidoPelaTutela(),
            default => $instituicaoId !== null
                && (
                    $instituicaoId === $solicitacao->instituicao_emissora_id
                    || (
                        $solicitacao->instituicao_emissora_id === null
                        && $instituicaoId === $solicitacao->instituicao_origem_id
                        && $instituicaoId === $solicitacao->instituicao_tutora_id
                    )
                )
                && in_array($solicitacao->tipo_documento, [
                    TipoDocumentoCodigo::CERTIFICADO->value,
                    TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value,
                    TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value,
                ], true),
        };
    }

    public function imprimirEmitidos(
        Request $request,
        EmitirSolicitacaoDocumento $emitirSolicitacao,
    ): HttpResponse {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['required', 'uuid', 'distinct'],
        ])['ids'];

        set_time_limit(300);

        $solicitacoes = SolicitacaoDocumento::query()
            ->with('aluno.user')
            ->whereKey($ids)
            ->get()
            ->keyBy(fn (SolicitacaoDocumento $s): string => (string) $s->getKey());

        abort_unless($solicitacoes->count() === count($ids), 404);

        $pasta = sys_get_temp_dir().'/sge-lote-'.Str::uuid();
        mkdir($pasta, 0700);

        try {
            $ficheiros = [];
            $falhas = [];

            foreach ($ids as $i => $id) {
                $solicitacao = $solicitacoes->get($id);

                abort_unless(
                    $this->podeVisualizarPdf($solicitacao) && $this->documentoFoiEmitido($solicitacao),
                    404
                );

                try {
                    $caminho = $pasta.'/'.$i.'.pdf';
                    file_put_contents($caminho, $emitirSolicitacao->gerarPdf($solicitacao));
                    $ficheiros[] = $caminho;
                } catch (\Throwable $e) {
                    $mensagem = $e instanceof ValidationException
                        ? collect($e->errors())->flatten()->implode(' ')
                        : 'Não foi possível gerar o PDF deste documento.';

                    $nomeAluno = $solicitacao->aluno_nome_snapshot
                        ?? $solicitacao->aluno?->user?->nome
                        ?? 'Estudante não identificado';

                    $falhas[] = 'Estudante "'.$nomeAluno.'": '.$mensagem;
                }
            }

            if ($falhas !== []) {
                return response(
                    "Não foi possível imprimir. Corrige estes pedidos:\n\n".implode("\n", $falhas),
                    422,
                    ['Content-Type' => 'text/plain; charset=UTF-8']
                );
            }

            if (count($ficheiros) === 1) {
                $conteudo = file_get_contents($ficheiros[0]);
            } else {
                $pdfunite = trim((string) shell_exec('command -v pdfunite 2>/dev/null'));

                if ($pdfunite !== '') {
                    $saida = $pasta.'/lote.pdf';
                    (new Process([$pdfunite, ...$ficheiros, $saida]))->setTimeout(60)->mustRun();
                    $conteudo = file_get_contents($saida);
                } else {
                    $urls = collect($ids)
                        ->map(fn (string $id): string => route(
                            'tenant.dashboard.solicitacoes-documentos.pdf',
                            ['solicitacao' => $id, 'inline' => 1],
                        ))
                        ->all();

                    return response()->view('solicitacoes-documentos.imprimir', [
                        'documentos' => collect($urls)->map(fn (string $url, int $index): array => [
                            'titulo' => 'Documento emitido',
                            'url' => $url,
                        ])->values()->all(),
                    ]);
                }
            }
        } finally {
            File::deleteDirectory($pasta);
        }

        return response($conteudo, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="documentos.pdf"',
        ]);
    }

    public function pdfEmitido(
        Request $request,
        SolicitacaoDocumento $solicitacao,
        EmitirSolicitacaoDocumento $emitirSolicitacao,
    ): HttpResponse {
        abort_unless(
            $this->podeVisualizarPdf($solicitacao) && $this->documentoFoiEmitido($solicitacao),
            404,
        );

        $filename = Str::slug($solicitacao->tipoLabel.'-'.$solicitacao->numero_processo).'.pdf';
        try {
            $pdf = $emitirSolicitacao->gerarPdf($solicitacao);
        } catch (\Throwable $e) {
            $mensagem = $e instanceof ValidationException
                ? collect($e->errors())->flatten()->implode(' ')
                : 'Não foi possível gerar o PDF deste documento.';

            return response(
                $mensagem,
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8'],
            );
        }

        $disposicao = $request->boolean('inline') ? 'inline' : 'attachment';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposicao.'; filename="'.$filename.'"',
        ]);
    }

    public function devolverPelaTutela(Request $request, SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        $validated = $request->validate([
            $solicitacao->temTutelaExterna() => $user?->instituicao?->tipo === 'instituto',
        ]);
        $user = $this->tenantUser();

        if (
            ! $solicitacao->eEspelhoNaTutela()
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

        if ($solicitacao->estadoTutelaNormalizado() !== 'recebido_colegio') {
            abort(422, 'O documento deve ser recebido no colégio antes de avisar o aluno.');
        }

        if (! $solicitacao->prontoParaTratamento()) {
            abort(422, 'Falta aprovar e registar o pagamento antes de avisar o aluno.');
        }

        $solicitacao->disponibilizarParaLevantamento();

        return back()->with('success', 'Aluno notificado de que o documento está disponível.');
    }

    public function marcarComoLevantado(Request $request, SolicitacaoDocumento $solicitacao): RedirectResponse
    {
        if (! $this->marcarComoLevantadoPermission($solicitacao)) {
            abort(403, 'Sem permissão para marcar como levantado.');
        }

        if (! $solicitacao->eEspelhoNaTutela() && ! $solicitacao->prontoParaTratamento()) {
            abort(422, 'Falta aprovar e registar o pagamento antes de registar o levantamento.');
        }

        $documentoExternoDisponivel = $solicitacao->emitidoPelaTutela()
            && $solicitacao->temTutelaExterna()
            && $solicitacao->estado_tutela === 'disponivel';

        if (! $documentoExternoDisponivel && ! $solicitacao->data_emissao && $solicitacao->status !== 'pronto') {
            abort(422, 'Só é possível registar o levantamento depois de o documento estar pronto.');
        }

        if ($solicitacao->levantamentoRegistado()) {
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

        $entregue = $solicitacao->levantamentoRegistado();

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

        $temTutelaPropria = app(\App\Services\Tenant\Tutela\TutelaPropriaService::class)
            ->instituicaoTemTutelaPropria($user);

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
            ->where(function (Builder $query): void {
                $query->whereNull('data_levantamento')
                    ->whereNotIn('status', ['entregue', 'rejeitado']);
            })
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
            'status' => $solicitacao->statusTratamento(),
            'aprovado' => $solicitacao->data_aprovacao !== null,
            'pago' => $solicitacao->pagamentoConfirmado(),
            'status_aluno' => match (true) {
                $solicitacao->status === SolicitacaoDocumento::STATUS_REJEITADO => SolicitacaoDocumento::STATUS_REJEITADO,
                $solicitacao->levantamentoRegistado() => SolicitacaoDocumento::STATUS_ENTREGUE,
                ! $solicitacao->pagamentoConfirmado() => 'aguarda_pagamento',
                $solicitacao->data_aprovacao === null => 'aguarda_aprovacao',
                default => 'aprovado_pago',
            },
            'responsavel_instituicao_id' => $solicitacao->instituicaoResponsavelId(),
            'instituicao_tutora_id' => $solicitacao->instituicao_tutora_id,
            'estado_pagamento' => $solicitacao->estado_pagamento ?? 'pendente',
            'ano_lectivo_id' => $solicitacao->ano_lectivo_id,
            'pagamento_pendente' => $solicitacao->data_aprovacao !== null
                && $solicitacao->statusTratamento() === SolicitacaoDocumento::STATUS_APROVADO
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
            'estado_tutela' => $solicitacao->estadoTutelaNormalizado(),
            'motivo_devolucao_tutela' => $solicitacao->motivo_devolucao_tutela,
            'data_recebimento_colegio' => $solicitacao->data_recebimento_colegio?->format('d/m/Y H:i'),
            'data_pagamento_confirmado' => $solicitacao->data_pagamento_confirmado?->format('d/m/Y H:i'),
            'data_emissao' => $solicitacao->data_emissao?->format('d/m/Y H:i'),
            'documento_gerado' => (bool) $solicitacao->data_emissao,
            'data_levantamento' => $solicitacao->data_levantamento?->format('d/m/Y H:i'),
            'created_at' => $solicitacao->created_at?->format('d/m/Y H:i'),
            'created_at_iso' => $solicitacao->created_at?->toIso8601String(),
            'data_pedido' => $solicitacao->created_at?->toDateString(),
            'fluxo_status' => $solicitacao->fluxo_status,
            'pendencia' => $this->elegibilidade->bloqueioAprovacao($solicitacao),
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
                    ->orWhere('instituicao_origem_id', $instituicaoId)
                    ->orWhere(function (Builder $query) use ($instituicaoId): void {
                        $query->whereIn('tipo_documento', SolicitacaoDocumento::tiposEmitidosPelaTutela())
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
            'can_aprovar' => $this->decidir($solicitacao)
                && $this->decisaoDisponivel($solicitacao)
                && $solicitacao->pagamentoConfirmado(),
            'can_marcar_pago' => $this->marcarComoPago($solicitacao)
                && in_array($solicitacao->statusTratamento(), [
                    SolicitacaoDocumento::STATUS_PENDENTE,
                    SolicitacaoDocumento::STATUS_APROVADO,
                    SolicitacaoDocumento::STATUS_PAGO,
                ], true)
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
            && in_array($solicitacao->statusTratamento(), [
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

        if ($solicitacao->levantamentoRegistado()) {
            return SolicitacaoDocumento::STATUS_ENTREGUE;
        }

        if (! $solicitacao->pagamentoConfirmado()) {
            return 'aguarda_pagamento';
        }

        if (! $solicitacao->data_aprovacao) {
            return 'aguarda_aprovacao';
        }

        if ($solicitacao->emitidoPelaTutela() && $solicitacao->temTutelaExterna()) {
            if ($solicitacao->estadoTutelaNormalizado() === 'disponivel') {
                return SolicitacaoDocumento::STATUS_PRONTO;
            }

            return 'em_processamento';
        }

        if ($solicitacao->status === SolicitacaoDocumento::STATUS_PRONTO || $solicitacao->data_emissao) {
            return SolicitacaoDocumento::STATUS_PRONTO;
        }

        if ($solicitacao->data_aprovacao || $solicitacao->status === SolicitacaoDocumento::STATUS_APROVADO) {
            return 'em_processamento';
        }

        return 'em_processamento';
    }

    private function mapearParaColegio(SolicitacaoDocumento $solicitacao): array
    {
        return $this->camposBase($solicitacao)
            + $this->camposAluno($solicitacao)
            + [
                'encaminhado_para_tutela' => $solicitacao->encaminhado_para_tutela,
                'encaminhado_em' => $solicitacao->data_encaminhamento?->format('d/m/Y H:i'),
                'aluno_id' => $solicitacao->aluno_id,
                'pode_imprimir' => $this->podeVisualizarPdf($solicitacao)
                    && $this->documentoFoiEmitido($solicitacao),
                'pdf_url' => $this->podeVisualizarPdf($solicitacao)
                    && $this->documentoFoiEmitido($solicitacao)
                    ? $this->pdfUrl($solicitacao)
                    : null,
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
                'pode_imprimir' => $this->podeVisualizarPdf($solicitacao)
                    && $this->documentoFoiEmitido($solicitacao),
                'pdf_url' => $this->podeVisualizarPdf($solicitacao)
                    && $this->documentoFoiEmitido($solicitacao)
                    ? $this->pdfUrl($solicitacao)
                    : null,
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
                'pode_imprimir' => $this->podeVisualizarPdf($solicitacao)
                    && $this->documentoFoiEmitido($solicitacao),
                'pdf_url' => $this->podeVisualizarPdf($solicitacao)
                    && $this->documentoFoiEmitido($solicitacao)
                    ? $this->pdfUrl($solicitacao)
                    : null,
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
