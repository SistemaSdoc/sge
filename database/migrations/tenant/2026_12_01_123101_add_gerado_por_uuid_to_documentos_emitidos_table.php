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
        if (! Schema::hasTable('documentos_emitidos') || Schema::hasColumn('documentos_emitidos', 'gerado_por_uuid')) {
            return;
        }

        Schema::table('documentos_emitidos', function (Blueprint $table): void {
            $table->uuid('gerado_por_uuid')->nullable()->after('gerado_por_id');
            $table->index('gerado_por_uuid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('documentos_emitidos') || ! Schema::hasColumn('documentos_emitidos', 'gerado_por_uuid')) {
            return;
        }

        Schema::table('documentos_emitidos', function (Blueprint $table): void {
            $table->dropIndex(['gerado_por_uuid']);
            $table->dropColumn('gerado_por_uuid');
        });
    }
};
