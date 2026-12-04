<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('disciplinas')) {
            return;
        }

        $centralConnection = config('tenancy.database.central_connection');

        $referenceTables = [
            'classe_turno_disciplina',
            'prazos_provas',
            'submissoes_provas',
        ];

        foreach ($referenceTables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'disciplina_id')) {
                continue;
            }

            $foreignKeys = collect(Schema::getForeignKeys($tableName))
                ->filter(fn (array $foreignKey): bool => ($foreignKey['foreign_table'] ?? null) === 'disciplinas')
                ->pluck('name');

            foreach ($foreignKeys as $foreignKey) {
                Schema::table($tableName, function (Blueprint $table) use ($foreignKey): void {
                    $table->dropForeign($foreignKey);
                });
            }
        }

        foreach (DB::table('disciplinas')->get() as $disciplina) {
            $centralDisciplina = DB::connection($centralConnection)
                ->table('disciplinas')
                ->where('nome', $disciplina->nome)
                ->first();

            if (! $centralDisciplina) {
                DB::connection($centralConnection)->table('disciplinas')->insert([
                    'id' => $disciplina->id,
                    'nome' => $disciplina->nome,
                    'sigla' => $disciplina->sigla,
                    'componente' => $disciplina->componente,
                    'carga_horaria' => 60,
                    'status' => 1,
                    'created_at' => $disciplina->created_at,
                    'updated_at' => $disciplina->updated_at,
                ]);

                $centralDisciplinaId = $disciplina->id;
            } else {
                $centralDisciplinaId = $centralDisciplina->id;
            }

            foreach ($referenceTables as $tableName) {
                if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'disciplina_id')) {
                    continue;
                }

                DB::table($tableName)
                    ->where('disciplina_id', $disciplina->id)
                    ->update(['disciplina_id' => $centralDisciplinaId]);
            }
        }

        Schema::dropIfExists('disciplinas');
    }

    public function down(): void
    {
        // O catálogo de disciplinas pertence à base central.
    }
};
