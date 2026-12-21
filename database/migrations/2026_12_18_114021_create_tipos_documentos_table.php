<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_documentos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('codigo')->unique();
            $table->string('nome');
            $table->string('categoria');
            $table->text('descricao')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        $agora = now();

        DB::table('tipos_documentos')->insert([
            [
                'id' => (string) Str::uuid(),
                'codigo' => 'declaracao',
                'nome' => 'Declaração Escolar sem Notas',
                'categoria' => 'sem_notas',
                'descricao' => 'Declaração escolar sem classificação ou notas.',
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'id' => (string) Str::uuid(),
                'codigo' => 'declaracao_com_notas',
                'nome' => 'Declaração Escolar com Notas',
                'categoria' => 'com_notas',
                'descricao' => 'Declaração escolar com notas e resultados académicos.',
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'id' => (string) Str::uuid(),
                'codigo' => 'historico',
                'nome' => 'Histórico Académico',
                'categoria' => 'com_notas',
                'descricao' => 'Registo do percurso e dos resultados académicos do aluno.',
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            [
                'id' => (string) Str::uuid(),
                'codigo' => 'certificado',
                'nome' => 'Certificado de Habilitações',
                'categoria' => 'nao_aplicavel',
                'descricao' => 'Certificado de conclusão ou habilitações académicas.',
                'ativo' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_documentos');
    }
};
