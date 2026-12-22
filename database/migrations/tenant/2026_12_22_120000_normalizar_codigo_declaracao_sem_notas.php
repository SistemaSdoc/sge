<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('solicitacoes_documentos')) {
            Schema::table('solicitacoes_documentos', function ($table): void {
                $table->string('tipo_documento', 100)
                    ->default('declaracao_sem_notas')
                    ->change();
            });

            DB::table('solicitacoes_documentos')
                ->where('tipo_documento', 'declaracao')
                ->update(['tipo_documento' => 'declaracao_sem_notas']);
        }

        if (Schema::hasTable('documentos')) {
            DB::table('documentos')
                ->where('subtipo', 'declaracao')
                ->update(['subtipo' => 'declaracao_sem_notas']);
        }

        if (Schema::hasTable('documentos_emitidos')) {
            DB::table('documentos_emitidos')
                ->where('tipo', 'declaracao')
                ->update(['tipo' => 'declaracao_sem_notas']);

            DB::table('documentos_emitidos')
                ->where('subtipo', 'declaracao')
                ->update(['subtipo' => 'declaracao_sem_notas']);
        }
    }

    public function down(): void
    {
        // Não desfaz normalização para evitar incompatibilidade com dados já migrados.
    }
};
