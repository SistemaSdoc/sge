<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('solicitacoes_edicao_pauta', function (Blueprint $table) {
            $table->index(
                ['turma_disciplina_professor_id', 'periodo', 'tipo', 'status'],
                'solicitacao_edicao_pauta_pendente_lookup'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solicitacoes_edicao_pauta', function (Blueprint $table) {
            $table->dropIndex('solicitacao_edicao_pauta_pendente_lookup');
        });
    }
};
