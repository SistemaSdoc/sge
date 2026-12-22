<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prazos_provas') || Schema::hasColumn('prazos_provas', 'instituicao_id')) {
            return;
        }

        Schema::table('prazos_provas', function (Blueprint $table) {
            $table->uuid('instituicao_id')->nullable()->after('id');
            $table->foreign('instituicao_id')->references('id')->on('instituicoes')->onDelete('cascade');
            $table->index('instituicao_id');
        });

        // Preencher instituicao_id dos prazos existentes (a partir do criador)
        DB::statement(
            'UPDATE prazos_provas
             SET instituicao_id = (
                 SELECT u.instituicao_id FROM users u WHERE u.id = prazos_provas.criado_por
             )
             WHERE instituicao_id IS NULL'
        );
    }

    public function down(): void
    {
        Schema::table('prazos_provas', function (Blueprint $table) {
            $table->dropForeign(['instituicao_id']);
            $table->dropIndex(['instituicao_id']);
            $table->dropColumn('instituicao_id');
        });
    }
};
