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
            $table->uuid('curso_tutelado_id')->nullable()->index();
        });

        $solicitacoesComCursoUnico = DB::table('solicitacoes_documentos as solicitacoes')
            ->join('instituicao_curso as instituicao_cursos', function ($join): void {
                $join->on('instituicao_cursos.curso_id', '=', 'solicitacoes.curso_id')
                    ->on('instituicao_cursos.instituicao_id', '=', 'solicitacoes.instituicao_origem_id');
            })
            ->join('curso_tutelado as cursos_tutelados', 'cursos_tutelados.instituicao_curso_id', '=', 'instituicao_cursos.id')
            ->whereNull('solicitacoes.tenant_origem_id')
            ->whereNull('solicitacoes.curso_tutelado_id')
            ->whereNotNull('solicitacoes.curso_id')
            ->whereNotNull('solicitacoes.instituicao_origem_id')
            ->groupBy('solicitacoes.id')
            ->havingRaw('COUNT(DISTINCT cursos_tutelados.id) = 1')
            ->select('solicitacoes.id');

        DB::table('solicitacoes_documentos as solicitacoes')
            ->join('instituicao_curso as instituicao_cursos', function ($join): void {
                $join->on('instituicao_cursos.curso_id', '=', 'solicitacoes.curso_id')
                    ->on('instituicao_cursos.instituicao_id', '=', 'solicitacoes.instituicao_origem_id');
            })
            ->join('curso_tutelado as cursos_tutelados', 'cursos_tutelados.instituicao_curso_id', '=', 'instituicao_cursos.id')
            ->whereIn('solicitacoes.id', $solicitacoesComCursoUnico)
            ->select('solicitacoes.id', 'cursos_tutelados.id as curso_tutelado_id')
            ->get()
            ->each(function (object $solicitacao): void {
                DB::table('solicitacoes_documentos')
                    ->where('id', $solicitacao->id)
                    ->update(['curso_tutelado_id' => $solicitacao->curso_tutelado_id]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solicitacoes_documentos', function (Blueprint $table) {
            $table->dropIndex(['curso_tutelado_id']);
            $table->dropColumn('curso_tutelado_id');
        });
    }
};
