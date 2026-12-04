<?php

namespace App\Actions\Tenant\SolicitacaoDocumento;

use App\Models\Tenant\SolicitacaoDocumento;
use App\Services\Tenant\SolicitacaoDocumento\EnviarCertificadoParaTutela;

class EncaminharCertificadosParaTutela
{
    public function __construct(
        private readonly EnviarCertificadoParaTutela $enviarCertificado,
    ) {}

    public function handle(string $instituicaoOrigemId): int
    {
        $solicitacoes = SolicitacaoDocumento::query()
            ->where('instituicao_origem_id', $instituicaoOrigemId)
            ->whereIn('tipo_documento', SolicitacaoDocumento::TIPOS_EMITIDOS_PELA_TUTELA)
            ->whereNotNull('data_aprovacao')
            ->where('estado_pagamento', 'pago')
            ->whereIn('status', [
                SolicitacaoDocumento::STATUS_APROVADO,
                SolicitacaoDocumento::STATUS_PAGO,
            ])
            ->where(function ($query): void {
                $query->whereNull('estado_tutela')
                    ->orWhere('estado_tutela', 'devolvido');
            })
            ->orderBy('created_at')
            ->get();

        $quantidadeEncaminhada = 0;

        foreach ($solicitacoes as $solicitacao) {
            if ($this->enviarCertificado->handle($solicitacao, required: false)) {
                $quantidadeEncaminhada++;
            }
        }

        return $quantidadeEncaminhada;
    }
}
