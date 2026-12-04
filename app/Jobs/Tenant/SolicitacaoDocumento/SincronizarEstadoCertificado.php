<?php

namespace App\Jobs\Tenant\SolicitacaoDocumento;

use App\Models\Central\Tenant;
use App\Models\Tenant\SolicitacaoDocumento;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SincronizarEstadoCertificado implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public array $backoff = [60, 300, 900];

    public function __construct(
        public string $tenantTutorId,
        public string $tenantOrigemId,
        public string $solicitacaoTutoraId,
        public string $solicitacaoOrigemId,
    ) {}

    public function handle(): void
    {
        $tenantTutor = Tenant::query()->findOrFail($this->tenantTutorId);
        $tenantOrigem = Tenant::query()->findOrFail($this->tenantOrigemId);

        $estado = $tenantTutor->runSafely(function (): array {
            $solicitacao = SolicitacaoDocumento::query()
                ->whereKey($this->solicitacaoTutoraId)
                ->where('tenant_origem_id', $this->tenantOrigemId)
                ->where('solicitacao_origem_id', $this->solicitacaoOrigemId)
                ->firstOrFail();

            return [
                'estado_tutela' => $solicitacao->estado_tutela,
                'motivo_devolucao_tutela' => $solicitacao->motivo_devolucao_tutela,
                'numero_registro_tutora' => $solicitacao->numero_registro_tutora,
                'data_emissao' => $solicitacao->data_emissao?->toDateTimeString(),
                'data_levantamento' => $solicitacao->data_levantamento?->toDateTimeString(),
            ];
        });

        $tenantOrigem->runSafely(function () use ($estado): void {
            $solicitacao = SolicitacaoDocumento::query()
                ->whereKey($this->solicitacaoOrigemId)
                ->where('tenant_tutor_id', $this->tenantTutorId)
                ->where('solicitacao_tutora_id', $this->solicitacaoTutoraId)
                ->firstOrFail();
            $estadoAnterior = $solicitacao->estado_tutela;

            $atributos = $estado;
            if ($estado['estado_tutela'] === 'entregue') {
                $atributos['status'] = SolicitacaoDocumento::STATUS_ENTREGUE;
            }

            $solicitacao->forceFill($atributos)->save();

            if ($estadoAnterior === $solicitacao->estado_tutela) {
                return;
            }

            [$titulo, $mensagem] = match ($solicitacao->estado_tutela) {
                'emitido' => [
                    'Documento emitido pela tutela',
                    'A instituição tutora emitiu o documento. O colégio pode ir recolhê-lo.',
                ],
                'devolvido' => [
                    'Documento devolvido pela tutela',
                    'O documento foi devolvido para correcção: '.$solicitacao->motivo_devolucao_tutela,
                ],
                default => [null, null],
            };

            if ($titulo && $mensagem) {
                $solicitacao->notificarStatus($titulo, $mensagem, 'instituicao');
            }
        });
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Falha ao sincronizar o estado de um documento tutelado', [
            'tenant_tutor_id' => $this->tenantTutorId,
            'tenant_origem_id' => $this->tenantOrigemId,
            'solicitacao_tutora_id' => $this->solicitacaoTutoraId,
            'solicitacao_origem_id' => $this->solicitacaoOrigemId,
            'exception' => $exception?->getMessage(),
        ]);

        if ($exception) {
            report($exception);
        }
    }
}
