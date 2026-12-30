<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conselho_nota_decisoes', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('nota_id')
                ->constrained('notas')
                ->restrictOnDelete();

            $table->foreignUuid('turma_aluno_id')
                ->constrained('turma_aluno')
                ->restrictOnDelete();

            $table->foreignUuid('turma_disciplina_professor_id')
                ->constrained('turma_disciplina_professor')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('periodo');

            $table->string('campo', 64);

            $table->unsignedBigInteger('sequencia');

            $table->json('valor_anterior')->nullable();
            $table->json('valor_aprovado')->nullable();

            $table->text('motivo');

            $table->enum('tipo', [
                'alteracao',
                'reversao',
            ])->default('alteracao');

            $table->foreignUuid('decisao_origem_id')
                ->nullable()
                ->constrained('conselho_nota_decisoes')
                ->restrictOnDelete();

            $table->uuid('operacao_id')->index();

            $table->foreignUuid('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                'decisao_origem_id',
                'conselho_decisao_origem_unique'
            );

            $table->unique(
                ['nota_id', 'campo', 'sequencia'],
                'conselho_nota_campo_sequencia_unique'
            );

            $table->index(
                ['nota_id', 'created_at'],
                'conselho_nota_historico_index'
            );

            $table->index(
                ['turma_aluno_id', 'created_at'],
                'conselho_aluno_historico_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conselho_nota_decisoes');
    }
};
