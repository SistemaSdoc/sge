<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $colunas = collect([
            'rupe_referencia',
            'rupe_entidade',
            'rupe_valor',
            'rupe_gerado_em',
        ])->filter(fn (string $coluna): bool => Schema::hasColumn('solicitacoes_documentos', $coluna))->all();

        if ($colunas !== []) {
            Schema::table('solicitacoes_documentos', function (Blueprint $table) use ($colunas): void {
                $table->dropColumn($colunas);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $colunasAusentes = collect([
            'rupe_referencia',
            'rupe_entidade',
            'rupe_valor',
            'rupe_gerado_em',
        ])->filter(fn (string $coluna): bool => ! Schema::hasColumn('solicitacoes_documentos', $coluna))->all();

        if ($colunasAusentes !== []) {
            Schema::table('solicitacoes_documentos', function (Blueprint $table) use ($colunasAusentes): void {
                if (in_array('rupe_referencia', $colunasAusentes, true)) {
                    $table->string('rupe_referencia')->nullable();
                }
                if (in_array('rupe_entidade', $colunasAusentes, true)) {
                    $table->string('rupe_entidade')->nullable();
                }
                if (in_array('rupe_valor', $colunasAusentes, true)) {
                    $table->decimal('rupe_valor', 10, 2)->nullable();
                }
                if (in_array('rupe_gerado_em', $colunasAusentes, true)) {
                    $table->timestamp('rupe_gerado_em')->nullable();
                }
            });
        }
    }
};
