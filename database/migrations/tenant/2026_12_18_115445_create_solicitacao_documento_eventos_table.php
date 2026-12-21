<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('solicitacoes_documentos_eventos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('solicitacao_documento_id')
                ->constrained('solicitacoes_documentos')
                ->cascadeOnDelete();
            $table->string('fluxo', 50);
            $table->string('estado', 100);
            $table->timestamp('ocorrido_em');
            $table->foreignUuid('utilizador_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo')->nullable();
            $table->timestamps();
            $table->index(['solicitacao_documento_id', 'fluxo', 'ocorrido_em'], 'solicitacoes_documentos_eventos_fluxo_data_idx');
        });

        DB::table('solicitacoes_documentos')
            ->select([
                'id',
                'status',
                'estado_pagamento',
                'pagamento_dispensado',
                'estado_tutela',
                'motivo_devolucao_tutela',
                'data_solicitacao',
                'data_aprovacao',
                'data_pagamento_confirmado',
                'data_encaminhamento',
                'data_emissao',
                'data_pronto',
                'data_levantamento',
                'data_recebimento_colegio',
                'updated_at',
            ])
            ->orderBy('id')
            ->chunk(250, function ($solicitacoes): void {
                $eventos = [];

                foreach ($solicitacoes as $solicitacao) {
                    $adicionar = function (string $fluxo, string $estado, ?string $ocorridoEm, ?string $motivo = null) use (&$eventos, $solicitacao): void {
                        if ($ocorridoEm === null) {
                            return;
                        }

                        $agora = now();
                        $eventos[] = [
                            'id' => (string) Str::uuid(),
                            'solicitacao_documento_id' => $solicitacao->id,
                            'fluxo' => $fluxo,
                            'estado' => $estado,
                            'ocorrido_em' => $ocorridoEm,
                            'utilizador_id' => null,
                            'motivo' => $motivo,
                            'created_at' => $agora,
                            'updated_at' => $agora,
                        ];
                    };

                    $adicionar('solicitacao', 'solicitado', $solicitacao->data_solicitacao);
                    $adicionar('solicitacao', 'aprovado', $solicitacao->data_aprovacao);
                    $adicionar('pagamento', 'pago', $solicitacao->data_pagamento_confirmado);
                    $adicionar('tutela', 'solicitado', $solicitacao->data_encaminhamento);
                    $adicionar('emissao', 'emitido', $solicitacao->data_emissao);

                    if ($solicitacao->data_pronto !== null) {
                        $disponivelNaTutela = $solicitacao->estado_tutela === 'disponivel';
                        $adicionar(
                            $disponivelNaTutela ? 'tutela' : 'emissao',
                            $disponivelNaTutela ? 'disponivel' : 'pronto',
                            $solicitacao->data_pronto,
                        );
                    }

                    $adicionar('levantamento', 'entregue', $solicitacao->data_levantamento);
                    $adicionar('tutela', 'recebido_colegio', $solicitacao->data_recebimento_colegio);

                    if (
                        $solicitacao->estado_tutela === 'devolvido'
                        && $solicitacao->motivo_devolucao_tutela !== null
                    ) {
                        $adicionar(
                            'tutela',
                            'devolvido',
                            $solicitacao->updated_at,
                            $solicitacao->motivo_devolucao_tutela,
                        );
                    }

                    if ($solicitacao->pagamento_dispensado) {
                        $adicionar('pagamento', 'isento', $solicitacao->data_solicitacao);
                    }
                }

                if ($eventos !== []) {
                    DB::table('solicitacoes_documentos_eventos')->insert($eventos);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitacoes_documentos_eventos');
    }
};
