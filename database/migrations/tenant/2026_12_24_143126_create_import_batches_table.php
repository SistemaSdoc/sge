<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->string('tenant_id', 36)->nullable()->index();

            $table->foreignUuid('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('ficheiro_nome');
            $table->char('ficheiro_hash', 64);

            $table->uuid('turma_id');
            $table->uuid('ano_lectivo_id');

            $table->string('modo', 40);
            // PAUTA_FINAL, MINI_PAUTA, etc.

            $table->string('estado', 30)
                ->default('PREVIA')
                ->index();
            // PREVIA, CONFIRMADO, CANCELADO

            $table->json('contadores')->nullable();

            $table->timestamp('confirmado_em')->nullable();
            $table->timestamp('cancelado_em')->nullable();

            $table->timestamps();

            $table->index(
                ['ficheiro_hash', 'estado'],
                'import_batches_hash_estado_idx'
            );

            $table->index(
                ['turma_id', 'ano_lectivo_id'],
                'import_batches_turma_ano_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batches');
    }
};