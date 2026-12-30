<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('submissoes_provas')) {
            return;
        }

        $indices = collect(Schema::getIndexes('submissoes_provas'));

        $hasNewUnique = $indices->contains(
            'name',
            'submissoes_provas_prazo_professor_turma_versao_unique'
        );

        $hasOldUnique = $indices->contains(
            'name',
            'submissoes_provas_prazo_prova_id_professor_id_versao_unique'
        );

        if (! $hasNewUnique || $hasOldUnique) {
            Schema::table('submissoes_provas', function (Blueprint $table) use ($hasNewUnique, $hasOldUnique): void {
                if ($hasOldUnique) {
                    $table->dropUnique('submissoes_provas_prazo_prova_id_professor_id_versao_unique');
                }

                if (! $hasNewUnique) {
                    $table->unique(
                        ['prazo_prova_id', 'professor_id', 'turma_id', 'versao'],
                        'submissoes_provas_prazo_professor_turma_versao_unique'
                    );
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('submissoes_provas')) {
            return;
        }

        $indices = collect(Schema::getIndexes('submissoes_provas'));

        $hasNewUnique = $indices->contains(
            'name',
            'submissoes_provas_prazo_professor_turma_versao_unique'
        );

        $hasOldUnique = $indices->contains(
            'name',
            'submissoes_provas_prazo_prova_id_professor_id_versao_unique'
        );

        if ($hasNewUnique || ! $hasOldUnique) {
            Schema::table('submissoes_provas', function (Blueprint $table) use ($hasNewUnique, $hasOldUnique): void {
                if ($hasNewUnique) {
                    $table->dropUnique('submissoes_provas_prazo_professor_turma_versao_unique');
                }

                if (! $hasOldUnique) {
                    $table->unique(
                        ['prazo_prova_id', 'professor_id', 'versao'],
                        'submissoes_provas_prazo_prova_id_professor_id_versao_unique'
                    );
                }
            });
        }
    }
};
