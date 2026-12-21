<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('solicitacoes_documentos', function (Blueprint $table) {
            $table->string('tipo_documento', 100)->default('declaracao')->change();
        });

        Schema::table('documentos', function (Blueprint $table) {
            $table->string('subtipo', 100)->change();
        });

        DB::table('documentos')
            ->where('subtipo', 'declaracao_sem_notas')
            ->update(['subtipo' => 'declaracao']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tiposPedidoNaoSuportados = DB::table('solicitacoes_documentos')
            ->whereNotIn('tipo_documento', ['declaracao', 'historico', 'certificado', 'declaracao_com_notas'])
            ->exists();
        $tiposConfiguradosNaoSuportados = DB::table('documentos')
            ->whereNotIn('subtipo', ['declaracao', 'declaracao_com_notas', 'certificado'])
            ->exists();

        if ($tiposPedidoNaoSuportados || $tiposConfiguradosNaoSuportados) {
            throw new RuntimeException('Não é possível reverter enquanto existirem tipos de documento personalizados.');
        }

        DB::table('documentos')
            ->where('subtipo', 'declaracao')
            ->update(['subtipo' => 'declaracao_sem_notas']);

        Schema::table('solicitacoes_documentos', function (Blueprint $table) {
            $table->enum('tipo_documento', [
                'declaracao',
                'historico',
                'certificado',
                'declaracao_com_notas',
            ])->default('declaracao')->change();
        });

        Schema::table('documentos', function (Blueprint $table) {
            $table->enum('subtipo', [
                'declaracao_sem_notas',
                'declaracao_com_notas',
                'certificado',
            ])->change();
        });
    }
};
