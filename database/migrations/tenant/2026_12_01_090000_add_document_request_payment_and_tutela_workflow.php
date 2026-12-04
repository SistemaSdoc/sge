<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitacoes_documentos', function (Blueprint $table): void {
            if (! Schema::hasColumn('solicitacoes_documentos', 'estado_tutela')) {
                $table->string('estado_tutela')->nullable()->index();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'motivo_devolucao_tutela')) {
                $table->text('motivo_devolucao_tutela')->nullable();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'data_recebimento_colegio')) {
                $table->timestamp('data_recebimento_colegio')->nullable();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'pagamento_id')) {
                $table->foreignUuid('pagamento_id')
                    ->nullable()
                    ->constrained('pagamentos')
                    ->nullOnDelete();
            }
        });

        Schema::table('pagamento_itens', function (Blueprint $table): void {
            if (! Schema::hasColumn('pagamento_itens', 'solicitacao_documento_id')) {
                $table->foreignUuid('solicitacao_documento_id')
                    ->nullable()
                    ->constrained('solicitacoes_documentos')
                    ->nullOnDelete();
            }
        });

        DB::table('solicitacoes_documentos')
            ->where('tipo_documento', 'certificado')
            ->whereNotNull('data_encaminhamento')
            ->where('status', 'rejeitado')
            ->whereNull('estado_tutela')
            ->update([
                'estado_tutela' => 'devolvido',
                'motivo_devolucao_tutela' => 'Pedido rejeitado pela instituição tutora antes da actualização do fluxo.',
            ]);

        DB::table('solicitacoes_documentos')
            ->where('tipo_documento', 'certificado')
            ->whereNotNull('data_encaminhamento')
            ->whereNotNull('data_emissao')
            ->whereNull('estado_tutela')
            ->update(['estado_tutela' => 'emitido']);

        DB::table('solicitacoes_documentos')
            ->where('tipo_documento', 'certificado')
            ->whereNotNull('data_encaminhamento')
            ->whereNull('data_emissao')
            ->whereNull('estado_tutela')
            ->update(['estado_tutela' => 'solicitado']);

        $indexes = collect(Schema::getIndexes('pagamento_itens'))->keyBy('name');

        if (! $indexes->has('pagamento_itens_periodo_lookup_index')) {
            Schema::table('pagamento_itens', function (Blueprint $table): void {
                $table->index(
                    ['aluno_id', 'item_pagavel_id', 'ano', 'mes', 'solicitacao_documento_id'],
                    'pagamento_itens_periodo_lookup_index',
                );
            });
        }

        $indexes = collect(Schema::getIndexes('pagamento_itens'))->keyBy('name');

        if ($indexes->has('pagamento_itens_periodo_unico')) {
            Schema::table('pagamento_itens', function (Blueprint $table): void {
                $table->dropUnique('pagamento_itens_periodo_unico');
            });
        }

        $indexes = collect(Schema::getIndexes('pagamento_itens'))->keyBy('name');

        if (! $indexes->has('pagamento_itens_solicitacao_documento_unique')) {
            Schema::table('pagamento_itens', function (Blueprint $table): void {
                $table->unique('solicitacao_documento_id', 'pagamento_itens_solicitacao_documento_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::table('pagamento_itens', function (Blueprint $table): void {
            $table->unique(
                ['aluno_id', 'item_pagavel_id', 'ano', 'mes'],
                'pagamento_itens_periodo_unico',
            );
        });

        Schema::table('pagamento_itens', function (Blueprint $table): void {
            $table->dropUnique('pagamento_itens_solicitacao_documento_unique');
            $table->dropIndex('pagamento_itens_periodo_lookup_index');
            $table->dropForeign(['solicitacao_documento_id']);
            $table->dropColumn('solicitacao_documento_id');
        });

        Schema::table('solicitacoes_documentos', function (Blueprint $table): void {
            $table->dropForeign(['pagamento_id']);
            $table->dropIndex(['estado_tutela']);
            $table->dropColumn([
                'estado_tutela',
                'motivo_devolucao_tutela',
                'data_recebimento_colegio',
                'pagamento_id',
            ]);
        });
    }
};
