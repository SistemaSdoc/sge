<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('justificativas_nao_submissao')) {
            return;
        }

        $indices = collect(Schema::getIndexes('justificativas_nao_submissao'));

        $hasUnique = $indices->contains(
            'name',
            'justificativas_prazo_professor_unique'
        );

        $oldIndex = 'justificativas_nao_submissao_prazo_prova_id_professor_id_index';
        $hasOldIndex = $indices->contains('name', $oldIndex);

        if (! $hasUnique || $hasOldIndex) {
            Schema::table('justificativas_nao_submissao', function (Blueprint $table) use ($hasUnique, $hasOldIndex, $oldIndex): void {
                if (! $hasUnique) {
                    $table->unique(
                        ['prazo_prova_id', 'professor_id'],
                        'justificativas_prazo_professor_unique'
                    );
                }

                if ($hasOldIndex) {
                    $table->dropIndex($oldIndex);
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('justificativas_nao_submissao')) {
            return;
        }

        $indices = collect(Schema::getIndexes('justificativas_nao_submissao'));

        $hasUnique = $indices->contains(
            'name',
            'justificativas_prazo_professor_unique'
        );

        $oldIndex = 'justificativas_nao_submissao_prazo_prova_id_professor_id_index';
        $hasOldIndex = $indices->contains('name', $oldIndex);

        if ($hasUnique || ! $hasOldIndex) {
            Schema::table('justificativas_nao_submissao', function (Blueprint $table) use ($hasUnique, $hasOldIndex): void {
                if ($hasUnique) {
                    $table->dropUnique('justificativas_prazo_professor_unique');
                }

                if (! $hasOldIndex) {
                    $table->index(
                        ['prazo_prova_id', 'professor_id'],
                        'justificativas_nao_submissao_prazo_prova_id_professor_id_index'
                    );
                }
            });
        }
    }
};
