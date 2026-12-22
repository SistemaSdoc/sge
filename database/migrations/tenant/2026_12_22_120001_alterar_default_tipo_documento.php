<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('solicitacoes_documentos')) {
            return;
        }

        Schema::table('solicitacoes_documentos', function (Blueprint $table): void {
            $table->string('tipo_documento', 100)
                ->default('declaracao_sem_notas')
                ->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('solicitacoes_documentos')) {
            return;
        }

        Schema::table('solicitacoes_documentos', function (Blueprint $table): void {
            $table->string('tipo_documento', 100)
                ->default('declaracao_sem_notas')
                ->change();
        });
    }
};
