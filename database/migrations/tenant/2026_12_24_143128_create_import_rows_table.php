<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_rows', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('import_batch_id')
                ->constrained('import_batches')
                ->cascadeOnDelete();

            $table->foreignUuid('import_batch_aluno_id')
                ->nullable()
                ->constrained('import_batch_alunos')
                ->cascadeOnDelete();

            // Origem documental.
            $table->string('folha_origem', 100)->nullable();
            $table->unsignedInteger('linha_origem')->nullable();

            // Resolução da disciplina.
            // disciplina_id pertence à base central: sem FK local.
            $table->uuid('disciplina_id')->nullable();
            $table->string('disciplina_lida')->nullable();
            $table->string('disciplina_estado', 30)->nullable();

            /*
             * Campos de mini-pauta.
             */
            $table->decimal('mac', 8, 2)->nullable();
            $table->decimal('npp', 8, 2)->nullable();
            $table->decimal('npt', 8, 2)->nullable();

            /*
             * Campos da pauta FINAL.
             */
            $table->decimal('mt1', 8, 2)->nullable();
            $table->decimal('mt2', 8, 2)->nullable();
            $table->decimal('mt3', 8, 2)->nullable();
            $table->decimal('mfd', 8, 2)->nullable();

            /*
             * Estado textual das células.
             * Exemplo: mt1_estado = EEF.
             * Não converter EEF em zero.
             */
            $table->string('mt1_estado', 30)->nullable();
            $table->string('mt2_estado', 30)->nullable();
            $table->string('mt3_estado', 30)->nullable();
            $table->string('mfd_estado', 30)->nullable();

            /*
             * Campos adicionais de mini-pauta.
             */
            $table->decimal('fi1', 8, 2)->nullable();
            $table->decimal('fi2', 8, 2)->nullable();
            $table->decimal('fi3', 8, 2)->nullable();

            $table->decimal('ex', 8, 2)->nullable();
            $table->decimal('mf', 8, 2)->nullable();
            $table->decimal('fi_anual', 8, 2)->nullable();

            /*
             * Faltas injustificadas da pauta FINAL.
             * Zero é um valor válido, não ausência de informação.
             */
            $table->decimal('faltas_injustificadas', 8, 2)->nullable();

            // Resultado específico da linha, quando aplicável.
            $table->string('resultado', 150)->nullable();
            $table->boolean('desistencia')->nullable();

            // Dados de validação e comparação.
            $table->decimal('mt_calculada', 8, 2)->nullable();
            $table->decimal('mt_pauta', 8, 2)->nullable();
            $table->decimal('mf_derivada', 8, 2)->nullable();

            $table->string('estado', 30)->default('PENDENTE');
            $table->json('motivos_json')->nullable();

            /*
             * Preservação documental:
             * valores originais, fórmulas e referências de células.
             */
            $table->json('dados_origem_json')->nullable();
            $table->json('formulas_json')->nullable();

            // Referência opcional ao histórico confirmado.
            $table->uuid('nota_id')->nullable()->index();

            $table->timestamps();

            $table->index(
                ['import_batch_id', 'estado'],
                'import_rows_batch_estado_idx'
            );

            $table->index(
                ['import_batch_id', 'folha_origem', 'linha_origem'],
                'import_rows_origem_idx'
            );

            $table->index(
                ['import_batch_aluno_id', 'disciplina_id'],
                'import_rows_aluno_disciplina_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
    }
};