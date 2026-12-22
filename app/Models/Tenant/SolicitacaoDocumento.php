<?php

namespace App\Models\Tenant;

use App\Enums\TipoDocumentoCodigo;
use App\Jobs\Tenant\SolicitacaoDocumento\SincronizarEstadoCertificado;
use App\Jobs\Tenant\SolicitacaoDocumento\SincronizarEstadoCertificadoNaTutela;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\TipoDocumento;
use App\Notifications\PagamentoConfirmadoNotification;
use App\Notifications\SolicitacaoDocumentoStatusNotification;
use App\Traits\HasUuid;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SolicitacaoDocumento extends Model
{
    use HasUuid;

    public const STATUS_PENDENTE = 'pendente';

    public const STATUS_APROVADO = 'aprovado';

    public const STATUS_REJEITADO = 'rejeitado';

    public const STATUS_PAGO = 'pago';

    public const STATUS_PRONTO = 'pronto';

    public const STATUS_ENTREGUE = 'entregue';

    public static function tiposSuportados(): array
    {
        return TipoDocumentoCodigo::suportados();
    }

    public static function tiposEmitidosPelaTutela(): array
    {
        return TipoDocumentoCodigo::emitidosPelaTutela();
    }

    protected $table = 'solicitacoes_documentos';

    protected $fillable = [
        'aluno_id',
        'curso_id',
        'curso_tutelado_id',
        'turma_id',
        'classe_id',
        'ano_lectivo_id',
        'instituicao_origem_id',
        'instituicao_tutora_id',
        'tenant_tutor_id',
        'tenant_origem_id',
        'solicitacao_origem_id',
        'solicitacao_tutora_id',
        'curso_tutelado_shared_id',
        'instituicao_aprovadora_id',
        'instituicao_emissora_id',
        'tipo_documento',
        'origem_solicitacao',
        'pagamento_dispensado',
        'motivo',
        'observacoes',
        'status',
        'numero_processo',
        'numero_processo_origem',
        'numero_registro_tutora',
        'aluno_nome_snapshot',
        'numero_estudante_snapshot',
        'instituicao_origem_nome_snapshot',
        'data_solicitacao',
        'data_aprovacao',
        'data_encaminhamento',
        'data_emissao',
        'data_pronto',
        'data_pagamento_confirmado',
        'pagamento_id',
        'estado_tutela',
        'motivo_devolucao_tutela',
        'data_recebimento_colegio',
        'estado_pagamento',
        'data_levantamento',
        'levantado_por_id',
    ];

    protected $casts = [
        'data_solicitacao' => 'datetime',
        'data_aprovacao' => 'datetime',
        'data_encaminhamento' => 'datetime',
        'data_emissao' => 'datetime',
        'data_pronto' => 'datetime',
        'data_pagamento_confirmado' => 'datetime',
        'data_recebimento_colegio' => 'datetime',
        'data_levantamento' => 'datetime',
        'pagamento_dispensado' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $solicitacao): void {
            if (blank($solicitacao->instituicao_emissora_id)) {
                $solicitacao->instituicao_emissora_id = $solicitacao->instituicao_origem_id
                    ?? $solicitacao->instituicao_tutora_id;
            }

            if (blank($solicitacao->instituicao_tutora_id)) {
                $solicitacao->instituicao_tutora_id = $solicitacao->instituicao_origem_id
                    ?? $solicitacao->instituicao_emissora_id;
            }

            if (
                blank($solicitacao->instituicao_aprovadora_id)
                && ! $solicitacao->emitidoPelaTutela()
            ) {
                $solicitacao->instituicao_aprovadora_id = $solicitacao->instituicao_tutora_id
                    ?? $solicitacao->instituicao_emissora_id;
            }

            if (blank($solicitacao->numero_processo)) {
                $solicitacao->numero_processo = self::gerarNumeroProcesso(
                    $solicitacao->instituicao_emissora_id,
                    $solicitacao->data_solicitacao ?? now()
                );
            }
        });

        static::created(function (self $solicitacao): void {
            $solicitacao->registarEvento(
                'solicitacao',
                'pendente',
                $solicitacao->data_solicitacao ?? $solicitacao->created_at,
            );

            if ($solicitacao->pagamento_dispensado) {
                $solicitacao->registarEvento('pagamento', 'isento', $solicitacao->created_at);
            }

            if ($solicitacao->estado_tutela !== null) {
                $solicitacao->registarEvento(
                    'tutela',
                    $solicitacao->estado_tutela,
                    $solicitacao->data_encaminhamento ?? $solicitacao->created_at,
                    $solicitacao->motivo_devolucao_tutela,
                );
            }
        });

        static::updated(function (self $solicitacao): void {
            if ($solicitacao->wasChanged('status') && $solicitacao->status !== self::STATUS_PAGO) {
                $dataEstado = match ($solicitacao->status) {
                    self::STATUS_APROVADO => $solicitacao->data_aprovacao,
                    self::STATUS_PRONTO => $solicitacao->data_pronto ?? $solicitacao->data_emissao,
                    self::STATUS_ENTREGUE => $solicitacao->data_levantamento,
                    default => null,
                };

                $solicitacao->registarEvento('solicitacao', $solicitacao->status, $dataEstado);
            }

            if ($solicitacao->wasChanged('estado_pagamento')) {
                $estadoPagamento = $solicitacao->pagamento_dispensado
                    ? 'isento'
                    : $solicitacao->estado_pagamento;

                $solicitacao->registarEvento(
                    'pagamento',
                    $estadoPagamento,
                    $solicitacao->data_pagamento_confirmado,
                );
            } elseif ($solicitacao->wasChanged('pagamento_dispensado')) {
                $solicitacao->registarEvento(
                    'pagamento',
                    $solicitacao->pagamento_dispensado ? 'isento' : $solicitacao->estado_pagamento,
                    $solicitacao->data_pagamento_confirmado,
                );
            }

            if ($solicitacao->wasChanged('estado_tutela') && $solicitacao->estado_tutela !== null) {
                $dataEstado = match ($solicitacao->estado_tutela) {
                    'solicitado' => $solicitacao->data_encaminhamento,
                    'emitido' => $solicitacao->data_emissao,
                    'recebido_colegio' => $solicitacao->data_recebimento_colegio,
                    'disponivel' => $solicitacao->data_pronto,
                    'entregue' => $solicitacao->data_levantamento,
                    default => null,
                };

                $solicitacao->registarEvento(
                    'tutela',
                    $solicitacao->estado_tutela,
                    $dataEstado,
                    $solicitacao->motivo_devolucao_tutela,
                );
            }
        });
    }

    private function registarEvento(
        string $fluxo,
        string $estado,
        ?CarbonInterface $ocorridoEm = null,
        ?string $motivo = null,
    ): void {
        $utilizadorId = auth('tenant')->id();
        $utilizadorLocal = $utilizadorId
            ? User::query()->whereKey($utilizadorId)->exists()
            : false;

        $this->eventos()->create([
            'fluxo' => $fluxo,
            'estado' => $estado,
            'ocorrido_em' => $ocorridoEm ?? now(),
            'utilizador_id' => $utilizadorLocal ? $utilizadorId : null,
            'motivo' => $motivo,
        ]);
    }

    public static function gerarNumeroProcesso(?string $instituicaoId, $dataReferencia = null): string
    {
        $instituicaoId ??= 'geral';
        $dataReferencia ??= now();

        $expressaoSequencia = match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(SUBSTR(numero_processo, 1, INSTR(numero_processo, '/') - 1) AS INTEGER) DESC",
            'pgsql' => "CAST(SPLIT_PART(numero_processo, '/', 1) AS INTEGER) DESC",
            default => "CAST(SUBSTRING_INDEX(numero_processo, '/', 1) AS UNSIGNED) DESC",
        };

        $ultimoNumero = self::query()
            ->where('instituicao_emissora_id', $instituicaoId)
            ->whereNotNull('numero_processo')
            ->orderByRaw($expressaoSequencia)
            ->value('numero_processo');

        $sequencia = 1;

        if ($ultimoNumero) {
            $parteSequencial = (int) explode('/', $ultimoNumero)[0];
            $sequencia = $parteSequencial + 1;
        }

        return sprintf('%05d/%s', $sequencia, $dataReferencia->year ?? now()->year);
    }

    /**
     * Retorna o ID da instituição responsável pela solicitação (para decisões, pagamento e levantamento).
     */
    public function instituicaoResponsavelId(): ?string
    {
        if ($this->emitidoPelaTutela()) {
            return $this->temTutelaExterna()
                ? $this->instituicao_tutora_id
                : ($this->instituicao_origem_id ?? $this->instituicao_emissora_id);
        }

        if ($this->instituicao_emissora_id) {
            return $this->instituicao_emissora_id;
        }

        // Fallback: origem ou tutora (se emissora não estiver definida)
        return $this->instituicao_origem_id ?? $this->instituicao_tutora_id;
    }

    public function emitidoPelaTutela(): bool
    {
        return in_array($this->tipo_documento, self::tiposEmitidosPelaTutela(), true);
    }

    public function pagamentoConfirmado(): bool
    {
        return $this->estado_pagamento === 'pago';
    }

    public function levantamentoRegistado(): bool
    {
        if (
            $this->emitidoPelaTutela()
            && $this->temTutelaExterna()
            && in_array($this->estado_tutela, ['entregue', 'recebido_colegio', 'disponivel'], true)
        ) {
            return $this->data_levantamento !== null;
        }

        return $this->status === self::STATUS_ENTREGUE || $this->data_levantamento !== null;
    }

    public function estadoTutelaNormalizado(): ?string
    {
        if (
            $this->emitidoPelaTutela()
            && $this->temTutelaExterna()
            && $this->estado_tutela === 'entregue'
            && ! $this->levantamentoRegistado()
        ) {
            return 'recebido_colegio';
        }

        return $this->estado_tutela;
    }

    public function statusTratamento(): string
    {
        if (
            $this->emitidoPelaTutela()
            && $this->temTutelaExterna()
            && in_array($this->estado_tutela, ['entregue', 'recebido_colegio', 'disponivel'], true)
            && $this->status === self::STATUS_ENTREGUE
            && ! $this->levantamentoRegistado()
        ) {
            if (! $this->pagamentoConfirmado()) {
                return $this->data_aprovacao ? self::STATUS_APROVADO : self::STATUS_PENDENTE;
            }

            return $this->data_aprovacao ? self::STATUS_APROVADO : self::STATUS_PAGO;
        }

        return $this->status;
    }

    /** Aprovado e pago para emissão e entrega no fluxo normal. */
    public function prontoParaTratamento(): bool
    {
        return $this->data_aprovacao !== null && $this->pagamentoConfirmado();
    }

    public function pedidoDirectoDoColegio(): bool
    {
        return $this->emitidoPelaTutela()
            && $this->origem_solicitacao === 'colegio'
            && $this->pagamento_dispensado
            && $this->eEspelhoNaTutela();
    }

    public function prontoParaEmissaoTutela(): bool
    {
        return $this->pedidoDirectoDoColegio()
            ? $this->estado_tutela === 'solicitado'
            : $this->prontoParaTratamento();
    }

    public function temTutelaExterna(): bool
    {
        return filled($this->instituicao_tutora_id)
            && $this->instituicao_tutora_id !== $this->instituicao_origem_id;
    }

    public function eEspelhoNaTutela(): bool
    {
        return filled($this->tenant_origem_id) && filled($this->solicitacao_origem_id);
    }

    public function getResponsavelInstituicaoIdAttribute(): ?string
    {
        return $this->instituicaoResponsavelId();
    }

    /**
     * Indica se o pedido já foi encaminhado pelo colégio para a tutela.
     * Baseia-se apenas em data_encaminhamento (independente de data_aprovacao).
     */
    public function getEncaminhadoParaTutelaAttribute(): bool
    {
        return (bool) $this->data_encaminhamento;
    }

    /**
     * Regista o encaminhamento do pedido para a instituição tutora.
     */
    public function encaminharParaTutela(): void
    {
        $this->data_encaminhamento = now();
        $this->estado_tutela = 'solicitado';
        $this->motivo_devolucao_tutela = null;
        $this->save();
    }

    public function getFluxoStatusAttribute(): string
    {
        if ($this->levantamentoRegistado()) {
            return self::STATUS_ENTREGUE;
        }

        if ($this->emitidoPelaTutela() && $this->eEspelhoNaTutela()) {
            return match ($this->estadoTutelaNormalizado()) {
                'solicitado' => 'solicitado_tutela',
                'emitido' => 'emitido',
                'devolvido' => 'devolvido',
                'recebido_colegio' => 'recebido_colegio',
                default => self::STATUS_PENDENTE,
            };
        }

        if ($this->emitidoPelaTutela() && $this->temTutelaExterna()) {
            $estadoTutela = $this->estadoTutelaNormalizado();

            if ($estadoTutela === 'disponivel') {
                return 'disponivel';
            }

            if ($estadoTutela === 'recebido_colegio') {
                return 'recebido_colegio';
            }

            if ($estadoTutela === 'emitido') {
                return 'emitido';
            }

            if ($estadoTutela === 'devolvido') {
                return 'devolvido';
            }

            if ($estadoTutela === 'solicitado') {
                return 'solicitado_tutela';
            }

            if ($this->data_aprovacao && $this->estado_pagamento === 'pago') {
                return 'pronto_tutela';
            }
        }

        if ($this->status === self::STATUS_REJEITADO) {
            return self::STATUS_REJEITADO;
        }

        if ($this->status === self::STATUS_PRONTO || $this->data_emissao) {
            return self::STATUS_PRONTO;
        }

        if ($this->status === self::STATUS_APROVADO || $this->data_aprovacao) {
            return $this->pagamentoConfirmado()
                ? self::STATUS_PAGO
                : self::STATUS_APROVADO;
        }

        if ($this->estado_pagamento === 'pago') {
            return self::STATUS_PAGO;
        }

        return self::STATUS_PENDENTE;
    }

    public function aprovar(?string $instituicaoAprovadoraId = null, ?string $observacoes = null): void
    {
        $this->status = self::STATUS_APROVADO;
        $this->instituicao_aprovadora_id = $instituicaoAprovadoraId ?? $this->instituicao_aprovadora_id;
        $this->observacoes = $observacoes ?? $this->observacoes;
        $this->data_aprovacao = now();
        $this->save();
        $this->sincronizarEstadoComTenantOrigem();
        $this->sincronizarEstadoComTenantTutora();

        $this->notificarStatus(
            'Pedido aprovado',
            'A sua solicitação de documento foi aprovada.',
            'aluno',
            route('tenant.dashboard.solicitacoes-documentos.index')
        );
    }

    public function rejeitar(): void
    {
        $this->status = self::STATUS_REJEITADO;
        $this->save();
        $this->sincronizarEstadoComTenantOrigem();
        $this->sincronizarEstadoComTenantTutora();

        $this->notificarStatus('Pedido rejeitado', 'A sua solicitação de documento foi rejeitada.');
    }

    public function emitir(?string $numeroRegistroTutela = null): void
    {
        $this->status = self::STATUS_PRONTO;
        $this->numero_registro_tutora = $numeroRegistroTutela ?? $this->numero_registro_tutora;
        $this->data_emissao = $this->data_emissao ?? now();
        $this->data_pronto = $this->data_pronto ?? $this->data_emissao;
        $this->save();
        $this->sincronizarEstadoComTenantOrigem();

        $this->notificarStatus(
            'Documento pronto',
            'O teu documento está pronto, podes dirigir-te à secretaria para o levantar.',
            'aluno',
            route('tenant.dashboard.solicitacoes-documentos.index')
        );
    }

    public function emitirPelaTutela(?string $numeroRegistroTutela = null): void
    {
        $this->forceFill([
            'estado_tutela' => 'emitido',
            'numero_registro_tutora' => $numeroRegistroTutela ?? $this->numero_registro_tutora,
            'data_emissao' => now(),
        ])->save();
        $this->sincronizarEstadoComTenantOrigem();
    }

    public function devolverPelaTutela(string $motivo): void
    {
        $this->forceFill([
            'estado_tutela' => 'devolvido',
            'motivo_devolucao_tutela' => $motivo,
        ])->save();
        $this->sincronizarEstadoComTenantOrigem();
    }

    public function confirmarRecebimentoNoColegio(): void
    {
        $this->forceFill([
            'estado_tutela' => 'recebido_colegio',
            'data_recebimento_colegio' => now(),
        ])->save();
        $this->sincronizarEstadoComTenantTutora();
    }

    public function disponibilizarParaLevantamento(): void
    {
        $this->forceFill([
            'estado_tutela' => 'disponivel',
            'data_pronto' => now(),
        ])->save();
        $this->sincronizarEstadoComTenantTutora();

        $this->notificarStatus(
            $this->tituloDocumentoDisponivel(),
            $this->mensagemDocumentoDisponivel(),
            'aluno',
            route('tenant.dashboard.solicitacoes-documentos.index')
        );
    }

    private function tituloDocumentoDisponivel(): string
    {
        return mb_ucfirst(mb_strtolower((string) $this->tipoLabel)).' disponível para levantamento';
    }

    private function mensagemDocumentoDisponivel(): string
    {
        return 'O teu '.mb_strtolower((string) $this->tipoLabel).' já está disponível para levantamento no colégio.';
    }

    /**
     * Notifica os utilizadores de gestão/secretaria de uma instituição.
     * Se não for indicada uma rota, usa a página adequada ao tipo da instituição
     * do destinatário (instituto → tutela, colégio → colégio).
     */
    protected function notificarAUsuariosDaInstituicao(?string $instituicaoId, string $titulo, string $mensagem, ?string $rota = null): void
    {
        if (! $instituicaoId) {
            return;
        }

        $users = User::query()
            ->with('instituicao')
            ->where('instituicao_id', $instituicaoId)
            ->get()
            ->filter(fn (User $user) => $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria']));

        foreach ($users as $user) {
            $url = $rota ?? ($user->instituicao?->tipo === 'instituto'
                ? route('tenant.dashboard.solicitacoes-documentos.tutela.index')
                : route('tenant.dashboard.solicitacoes-documentos.colegio.index'));

            $user->notify(new SolicitacaoDocumentoStatusNotification(
                titulo: $titulo,
                mensagem: $mensagem,
                solicitacaoId: $this->id,
                tipoDocumento: $this->tipoLabel,
                categoria: 'instituicao',
                url: $url,
            ));
        }
    }

    public function notificarStatus(string $titulo, string $mensagem, ?string $categoria = 'aluno', ?string $rota = null): void
    {
        if ($categoria === 'instituicao') {
            $this->notificarAUsuariosDaInstituicao($this->instituicao_origem_id, $titulo, $mensagem, $rota);

            return;
        }

        if ($categoria === 'tutela') {
            $this->notificarAUsuariosDaInstituicao($this->instituicao_tutora_id, $titulo, $mensagem, $rota);

            return;
        }

        $user = $this->aluno?->user;

        if (! $user) {
            return;
        }

        $user->notify(new SolicitacaoDocumentoStatusNotification(
            titulo: $titulo,
            mensagem: $mensagem,
            solicitacaoId: $this->id,
            tipoDocumento: $this->tipoLabel,
            categoria: 'aluno',
            url: $rota ?? route('tenant.dashboard.solicitacoes-documentos.index'),
        ));
    }

    /**
     * Marca a solicitação como paga (utilizado pela secretaria) e notifica o aluno.
     */
    public function marcarComoPago(): void
    {
        if (! $this->emitidoPelaTutela()) {
            $this->status = self::STATUS_PAGO;
        }

        $this->estado_pagamento = 'pago';
        $this->data_pagamento_confirmado = $this->data_pagamento_confirmado ?? now();
        $this->save();
        $this->sincronizarEstadoComTenantTutora();

        $user = $this->aluno?->user;

        if ($user) {
            $user->notify(new PagamentoConfirmadoNotification(
                $this,
                categoria: 'aluno',
                url: route('tenant.dashboard.solicitacoes-documentos.index'),
            ));
        }
    }

    public function associarPagamento(string $pagamentoId, mixed $dataPagamento = null): void
    {
        $this->forceFill([
            'pagamento_id' => $pagamentoId,
            'estado_pagamento' => 'pago',
            'data_pagamento_confirmado' => $dataPagamento ?? now(),
        ])->save();
        $this->sincronizarEstadoComTenantTutora();

        $user = $this->aluno?->user;

        if ($user) {
            $user->notify(new PagamentoConfirmadoNotification(
                $this,
                categoria: 'aluno',
                url: route('tenant.dashboard.solicitacoes-documentos.index'),
            ));
        }
    }

    /**
     * Registra o levantamento físico do documento pelo aluno.
     * Opcionalmente pode receber o utilizador que registou o levantamento.
     */
    public function marcarComoLevantado(?User $usuario = null): void
    {
        $this->status = self::STATUS_ENTREGUE;
        $this->data_levantamento = now();
        if ($this->emitidoPelaTutela() && $this->temTutelaExterna()) {
            $this->estado_tutela = 'entregue';
        }

        if ($usuario) {
            $this->levantado_por_id = $usuario->id;
        }
        $this->save();

        if ($this->eEspelhoNaTutela()) {
            $this->sincronizarEstadoComTenantOrigem();
        } else {
            $this->sincronizarEstadoComTenantTutora();
        }
    }

    private function sincronizarEstadoComTenantOrigem(): void
    {
        if (! $this->tenant_origem_id || ! $this->solicitacao_origem_id || ! $this->tenant_tutor_id) {
            return;
        }

        $this->sincronizarEstadoAposCommit(new SincronizarEstadoCertificado(
            (string) $this->tenant_tutor_id,
            (string) $this->tenant_origem_id,
            (string) $this->getKey(),
            (string) $this->solicitacao_origem_id,
        ));
    }

    private function sincronizarEstadoComTenantTutora(): void
    {
        $tenantOrigemId = (string) tenancy()->tenant?->getTenantKey();

        if (
            blank($tenantOrigemId)
            || blank($this->tenant_tutor_id)
            || blank($this->solicitacao_tutora_id)
        ) {
            return;
        }

        $this->sincronizarEstadoAposCommit(new SincronizarEstadoCertificadoNaTutela(
            $tenantOrigemId,
            (string) $this->tenant_tutor_id,
            (string) $this->getKey(),
            (string) $this->solicitacao_tutora_id,
        ));
    }

    private function sincronizarEstadoAposCommit(object $job): void
    {
        $sincronizar = function () use ($job): void {
            try {
                Bus::dispatchSync($job);
            } catch (Throwable $exception) {
                Log::warning('A sincronização imediata do estado documental falhou; o job será enfileirado.', [
                    'job' => $job::class,
                    'exception' => $exception->getMessage(),
                ]);

                try {
                    Bus::dispatch($job);
                } catch (Throwable $queueException) {
                    Log::error('Não foi possível enfileirar a sincronização do estado documental.', [
                        'job' => $job::class,
                        'exception' => $queueException->getMessage(),
                    ]);
                    report($queueException);
                }
            }
        };

        $connection = $this->getConnection();

        if ($connection->transactionLevel() > 0) {
            $connection->afterCommit($sincronizar);

            return;
        }

        $sincronizar();
    }

    public function getTipoLabelAttribute(): string
    {
        // Preferir labels definidos em config/documentos.php para manter
        // um único local de verdade. Se a configuração não estiver presente,
        // usar rótulos por defeito.
        $tiposBase = config('documentos.types_base', []);

        foreach ($tiposBase as $tipo) {
            if (($tipo['value'] ?? null) === $this->tipo_documento) {
                return $tipo['label'] ?? (string) $this->tipo_documento;
            }
        }

        $cert = config('documentos.certificado');
        if (isset($cert['value']) && $cert['value'] === $this->tipo_documento) {
            return $cert['label'] ?? (string) $this->tipo_documento;
        }

        // Fallback antigo
        return match ($this->tipo_documento) {
            TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value => 'Declaração sem notas',
            'historico' => 'Histórico',
            TipoDocumentoCodigo::DECLARACAO_COM_NOTAS->value => 'Declaração com notas',
            default => ucfirst((string) $this->tipo_documento),
        };
    }

    public function aluno()
    {
        return $this->belongsTo(Aluno::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class)->withTrashed();
    }

    public function cursoTutelado(): BelongsTo
    {
        return $this->belongsTo(CursoTutelado::class, 'curso_tutelado_id');
    }

    public function cursoTuteladoShared(): BelongsTo
    {
        return $this->belongsTo(CursoTuteladoShared::class, 'curso_tutelado_shared_id');
    }

    public function turma()
    {
        return $this->belongsTo(Turma::class);
    }

    public function classe()
    {
        return $this->belongsTo(Classe::class);
    }

    public function anoLectivo()
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    public function instituicaoOrigem()
    {
        return $this->belongsTo(Instituicao::class, 'instituicao_origem_id');
    }

    public function instituicaoTutora()
    {
        return $this->belongsTo(Instituicao::class, 'instituicao_tutora_id');
    }

    public function instituicaoAprovadora()
    {
        return $this->belongsTo(Instituicao::class, 'instituicao_aprovadora_id');
    }

    public function instituicaoEmissora()
    {
        return $this->belongsTo(Instituicao::class, 'instituicao_emissora_id');
    }

    public function levantadoPor()
    {
        return $this->belongsTo(User::class, 'levantado_por_id');
    }

    public function pagamento()
    {
        return $this->belongsTo(Pagamento::class);
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_documento', 'codigo');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(SolicitacaoDocumentoEvento::class, 'solicitacao_documento_id')
            ->orderBy('ocorrido_em')
            ->orderBy('created_at');
    }
}
