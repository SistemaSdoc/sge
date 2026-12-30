<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batch_alunos', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('import_batch_id')
                ->constrained('import_batches')
                ->cascadeOnDelete();

            // Resolução da identidade: pode ficar pendente na pré-visualização.
            $table->uuid('aluno_id')->nullable();
            $table->uuid('turma_aluno_id')->nullable();

            // Identificação documental do aluno na pauta.
            $table->unsignedInteger('numero_pauta')->nullable();
            $table->string('nome_original');
            $table->text('formula_nome_original')->nullable();

            // Dados globais da pauta FINAL.
            $table->string('resultado_final', 150)->nullable();
            $table->decimal('quadro_honra', 8, 2)->nullable();

            $table->string('estado_resolucao', 30)
                ->default('PENDENTE');
            // PENDENTE, RESOLVIDO, AMBIGUO, NAO_ENCONTRADO

            $table->json('motivos_json')->nullable();

            $table->timestamps();

            $table->index(
                ['import_batch_id', 'estado_resolucao'],
                'batch_alunos_estado_idx'
            );

            $table->index(
                ['import_batch_id', 'numero_pauta'],
                'batch_alunos_numero_idx'
            );

            $table->index('aluno_id');
            $table->index('turma_aluno_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batch_alunos');
    }
};