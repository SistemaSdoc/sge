<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mini_pauta_arquivos', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('turma_disciplina_professor_id')
                ->constrained('turma_disciplina_professor')
                ->restrictOnDelete();

            $table->foreignUuid('professor_id')
                ->constrained('professores')
                ->restrictOnDelete();

            $table->foreignUuid('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('periodo');
            $table->string('nome_original');
            $table->string('caminho', 1024);
            $table->string('extensao', 10);
            $table->unsignedBigInteger('tamanho_bytes');
            $table->char('hash_sha256', 64);

            $table->timestamps();

            $table->unique(
                ['turma_disciplina_professor_id', 'periodo', 'hash_sha256'],
                'mini_pauta_arquivo_hash_unique'
            );

            $table->index(
                ['turma_disciplina_professor_id', 'periodo', 'created_at'],
                'mini_pauta_arquivo_consulta_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mini_pauta_arquivos');
    }
};