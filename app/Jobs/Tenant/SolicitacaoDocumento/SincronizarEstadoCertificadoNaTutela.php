<?php

namespace App\Jobs\Tenant\SolicitacaoDocumento;

use App\Models\Central\Tenant;
use App\Models\Tenant\SolicitacaoDocumento;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SincronizarEstadoCertificadoNaTutela implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $tenantOrigemId,
        public string $tenantTutorId,
        public string $solicitacaoOrigemId,
        public string $solicitacaoTutoraId,
    ) {}

    public function handle(): void
    {
        $tenantOrigem = Tenant::query()->findOrFail($this->tenantOrigemId);
        $tenantTutor = Tenant::query()->findOrFail($this->tenantTutorId);

        $estado = $tenantOrigem->runSafely(function (): array {
            $solicitacao = SolicitacaoDocumento::query()
                ->whereKey($this->solicitacaoOrigemId)
                ->where('tenant_tutor_id', $this->tenantTutorId)
                ->where('solicitacao_tutora_id', $this->solicitacaoTutoraId)
                ->firstOrFail();

            return [
                'status' => $solicitacao->status,
                'origem_solicitacao' => $solicitacao->origem_solicitacao,
                'pagamento_dispensado' => $solicitacao->pagamento_dispensado,
                'estado_pagamento' => $solicitacao->estado_pagamento,
                'data_aprovacao' => $solicitacao->data_aprovacao?->toDateTimeString(),
                'data_pagamento_confirmado' => $solicitacao->data_pagamento_confirmado?->toDateTimeString(),
                'estado_tutela' => $solicitacao->estado_tutela,
                'motivo_devolucao_tutela' => $solicitacao->motivo_devolucao_tutela,
                'numero_registro_tutora' => $solicitacao->numero_registro_tutora,
                'data_emissao' => $solicitacao->data_emissao?->toDateTimeString(),
                'data_recebimento_colegio' => $solicitacao->data_recebimento_colegio?->toDateTimeString(),
                'data_pronto' => $solicitacao->data_pronto?->toDateTimeString(),
                'data_levantamento' => $solicitacao->data_levantamento?->toDateTimeString(),
            ];
        });

        $tenantTutor->runSafely(function () use ($estado): void {
            $solicitacao = SolicitacaoDocumento::query()
                ->whereKey($this->solicitacaoTutoraId)
                ->where('tenant_origem_id', $this->tenantOrigemId)
                ->where('solicitacao_origem_id', $this->solicitacaoOrigemId)
                ->firstOrFail();

            $atributos = $estado;
            $pedidoDirecto = $solicitacao->pedidoDirectoDoColegio();

            if ($pedidoDirecto) {
                $atributos = array_intersect_key($estado, array_flip([
                    'estado_tutela',
                    'motivo_devolucao_tutela',
                    'numero_registro_tutora',
                    'data_emissao',
                    'data_recebimento_colegio',
                    'data_pronto',
                ]));
            }

            if (! $pedidoDirecto && $estado['estado_tutela'] === 'entregue') {
                $atributos['status'] = SolicitacaoDocumento::STATUS_ENTREGUE;
            }

            $solicitacao->forceFill($atributos)->save();
        });
    }
}
