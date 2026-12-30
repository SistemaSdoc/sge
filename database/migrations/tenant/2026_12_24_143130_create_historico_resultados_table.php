<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historico_resultados', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->string('tenant_id', 36)->nullable()->index();

            $table->foreignUuid('turma_aluno_id')
                ->constrained('turma_aluno')
                ->restrictOnDelete();

            // Dados de contexto para consulta.
            $table->uuid('aluno_id');
            $table->uuid('turma_id');
            $table->uuid('ano_lectivo_id');

            // Resultado oficial, sem recálculo.
            $table->string('resultado_final', 150)->nullable();

            // Indicador documental independente das notas.
            $table->decimal('quadro_honra', 8, 2)->nullable();

            $table->foreignUuid('import_batch_id')
                ->nullable()
                ->constrained('import_batches')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                'turma_aluno_id',
                'historico_resultados_turma_aluno_unique'
            );

            $table->index(
                ['aluno_id', 'ano_lectivo_id'],
                'historico_resultados_aluno_ano_idx'
            );

            $table->index(
                ['turma_id', 'ano_lectivo_id'],
                'historico_resultados_turma_ano_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico_resultados');
    }
};