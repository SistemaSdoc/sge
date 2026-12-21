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
        Schema::table('solicitacoes_documentos', function (Blueprint $table) {
            if (! Schema::hasColumn('solicitacoes_documentos', 'origem_solicitacao')) {
                $table->string('origem_solicitacao')->default('aluno');
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'pagamento_dispensado')) {
                $table->boolean('pagamento_dispensado')->default(false);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solicitacoes_documentos', function (Blueprint $table) {
            if (Schema::hasColumn('solicitacoes_documentos', 'pagamento_dispensado')) {
                $table->dropColumn('pagamento_dispensado');
            }

            if (Schema::hasColumn('solicitacoes_documentos', 'origem_solicitacao')) {
                $table->dropColumn('origem_solicitacao');
            }
        });
    }
};
