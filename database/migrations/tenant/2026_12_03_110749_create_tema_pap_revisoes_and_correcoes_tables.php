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
        Schema::create('revisoes_tema_pap', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('grupo_pap_id')->constrained('grupo_pap')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->uuid('utilizador_id')->nullable();
            $table->uuid('utilizador_externo_id')->nullable();
            $table->string('utilizador_externo_tenant_id')->nullable();
            $table->string('utilizador_nome')->nullable();
            $table->string('estado');
            $table->timestamp('solicitado_em');
            $table->timestamp('respondido_em')->nullable();
            $table->timestamp('concluido_em')->nullable();
            $table->timestamps();

            $table->foreign('utilizador_id')->references('id')->on('users')->nullOnDelete();
            $table->unique(['grupo_pap_id', 'numero']);
            $table->index(['grupo_pap_id', 'estado']);
        });

        Schema::create('correcoes_tema_pap', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('revisao_tema_pap_id')
                ->constrained('revisoes_tema_pap')
                ->cascadeOnDelete();
            $table->string('campo', 50);
            $table->text('comentario');
            $table->timestamps();

            $table->unique(['revisao_tema_pap_id', 'campo']);
        });

        Schema::table('historico_aprovacao_pap', function (Blueprint $table) {
            $table->text('estudo_caso')->nullable()->after('tema');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('historico_aprovacao_pap', function (Blueprint $table) {
            $table->dropColumn('estudo_caso');
        });

        Schema::dropIfExists('correcoes_tema_pap');
        Schema::dropIfExists('revisoes_tema_pap');
    }
};
