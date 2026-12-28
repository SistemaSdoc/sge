<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('elementos_grupo_pap')
            ->whereNotNull('nota_individual')
            ->update([
                'nota_individual' => DB::raw('ROUND(nota_individual)'),
            ]);

        Schema::table('elementos_grupo_pap', function (Blueprint $table): void {
            $table->unsignedTinyInteger('nota_individual')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('elementos_grupo_pap', function (Blueprint $table): void {
            $table->decimal('nota_individual', 5, 2)->nullable()->change();
        });
    }
};
