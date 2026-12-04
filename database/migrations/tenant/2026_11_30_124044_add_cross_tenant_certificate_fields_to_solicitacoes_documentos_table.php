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
        $indexes = collect(Schema::getIndexes('solicitacoes_documentos'))->pluck('name');

        Schema::table('solicitacoes_documentos', function (Blueprint $table) use ($indexes) {
            if (! Schema::hasColumn('solicitacoes_documentos', 'tenant_tutor_id')) {
                $table->string('tenant_tutor_id')->nullable()->index();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'tenant_origem_id')) {
                $table->string('tenant_origem_id')->nullable()->index();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'solicitacao_origem_id')) {
                $table->uuid('solicitacao_origem_id')->nullable();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'solicitacao_tutora_id')) {
                $table->uuid('solicitacao_tutora_id')->nullable()->index();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'curso_tutelado_shared_id')) {
                $table->uuid('curso_tutelado_shared_id')->nullable()->index();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'aluno_nome_snapshot')) {
                $table->string('aluno_nome_snapshot')->nullable();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'numero_estudante_snapshot')) {
                $table->string('numero_estudante_snapshot')->nullable();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'instituicao_origem_nome_snapshot')) {
                $table->string('instituicao_origem_nome_snapshot')->nullable();
            }

            if (! Schema::hasColumn('solicitacoes_documentos', 'numero_processo_origem')) {
                $table->string('numero_processo_origem')->nullable();
            }

            if (! $indexes->contains('solicitacoes_documentos_origem_unique')) {
                $table->unique(
                    ['tenant_origem_id', 'solicitacao_origem_id'],
                    'solicitacoes_documentos_origem_unique'
                );
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solicitacoes_documentos', function (Blueprint $table) {
            $table->dropUnique('solicitacoes_documentos_origem_unique');
            $table->dropIndex(['tenant_tutor_id']);
            $table->dropIndex(['tenant_origem_id']);
            $table->dropIndex(['solicitacao_tutora_id']);
            $table->dropIndex(['curso_tutelado_shared_id']);
            $table->dropColumn([
                'tenant_tutor_id',
                'tenant_origem_id',
                'solicitacao_origem_id',
                'solicitacao_tutora_id',
                'curso_tutelado_shared_id',
                'aluno_nome_snapshot',
                'numero_estudante_snapshot',
                'instituicao_origem_nome_snapshot',
                'numero_processo_origem',
            ]);
        });
    }
};
