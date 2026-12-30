<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historico_notas', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('tenant_id')->nullable()->index();

            // Ligação ao vínculo histórico (tenant)
            $table->uuid('turma_aluno_id');
            $table->foreign('turma_aluno_id')->references('id')->on('turma_aluno')->cascadeOnDelete();

            // Denormalizado — tenant
            $table->uuid('aluno_id');
            $table->uuid('turma_id');
            $table->foreign('aluno_id')->references('id')->on('alunos');
            $table->foreign('turma_id')->references('id')->on('turmas');

            // Denormalizado — CENTRAL (sem FK: MySQL não permite cross-database)
            $table->uuid('ano_lectivo_id')->index();
            $table->uuid('disciplina_id')->index();

            foreach ([1, 2, 3] as $t) {
                $table->decimal("mac{$t}", 5, 2)->nullable();
                $table->decimal("npp{$t}", 5, 2)->nullable();
                $table->decimal("npt{$t}", 5, 2)->nullable();
                $table->decimal("mt{$t}", 5, 2)->nullable();
            }
            $table->unsignedInteger('fi1')->nullable();
            $table->unsignedInteger('fi2')->nullable();
            $table->unsignedInteger('fi3')->nullable();

            $table->decimal('mfd', 5, 2)->nullable();
            $table->decimal('ex', 5, 2)->nullable();
            $table->decimal('mf', 5, 2)->nullable();
            $table->unsignedInteger('fi_anual')->nullable();
            $table->string('resultado')->nullable();
            $table->boolean('desistencia')->default(false);

            $table->string('origem', 20)->default('IMPORTADA');
            $table->uuid('import_batch_id')->nullable();
            $table->foreign('import_batch_id')->references('id')->on('import_batches')->nullOnDelete();
            $table->uuid('import_row_id')->nullable();

            $table->timestamps();

            $table->unique(['turma_aluno_id', 'disciplina_id'], 'historico_notas_turma_aluno_disciplina_unique');
            $table->index(['aluno_id', 'ano_lectivo_id'], 'historico_notas_aluno_ano_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico_notas');
    }
};