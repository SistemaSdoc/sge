<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('planificacoes', 'curso_id')) {
            Schema::table('planificacoes', function (Blueprint $table): void {
                $table->uuid('curso_id')->nullable()->after('instituicao_id');
                $table->index('curso_id');
            });
        }

        $indices = collect(Schema::getIndexes('planificacoes'));

        if ($indices->contains('name', 'planificacoes_chave_unica')) {
            Schema::table('planificacoes', function (Blueprint $table): void {
                $table->dropUnique('planificacoes_chave_unica');
            });
        }

        $indices = collect(Schema::getIndexes('planificacoes'));

        if (! $indices->contains('name', 'planificacoes_chave_unica')) {
            Schema::table('planificacoes', function (Blueprint $table): void {
                $table->unique(
                    ['ano_letivo_id', 'curso_id', 'disciplina_id', 'classe_id', 'periodo'],
                    'planificacoes_chave_unica'
                );
            });
        }

        DB::statement('
            UPDATE planificacoes
            SET curso_id = (
                SELECT DISTINCT cc.curso_tutelado_id
                FROM classe_turno_disciplina ctd
                JOIN curso_classe_turno cct ON cct.id = ctd.curso_classe_turno_id
                JOIN curso_classe cc ON cc.id = cct.curso_classe_id
                WHERE cc.classe_id = planificacoes.classe_id
                  AND ctd.disciplina_id = planificacoes.disciplina_id
                LIMIT 1
            )
            WHERE curso_id IS NULL
        ');
    }

    public function down(): void
    {
        if (! Schema::hasTable('planificacoes')
            || ! Schema::hasColumn('planificacoes', 'curso_id')) {
            return;
        }

        $indices = collect(Schema::getIndexes('planificacoes'));

        if ($indices->contains('name', 'planificacoes_chave_unica')) {
            Schema::table('planificacoes', function (Blueprint $table): void {
                $table->dropUnique('planificacoes_chave_unica');
            });
        }

        $indices = collect(Schema::getIndexes('planificacoes'));

        if ($indices->contains('name', 'planificacoes_curso_id_index')) {
            Schema::table('planificacoes', function (Blueprint $table): void {
                $table->dropIndex('planificacoes_curso_id_index');
            });
        }

        Schema::table('planificacoes', function (Blueprint $table): void {
            $table->dropColumn('curso_id');
        });

        Schema::table('planificacoes', function (Blueprint $table): void {
            $table->unique(
                ['ano_letivo_id', 'disciplina_id', 'classe_id', 'periodo'],
                'planificacoes_chave_unica'
            );
        });
    }
};
