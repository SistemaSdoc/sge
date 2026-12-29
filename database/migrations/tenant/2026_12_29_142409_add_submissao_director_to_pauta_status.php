<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pauta_status', function (Blueprint $table) {
            $table->timestamp('submetida_director_em')->nullable()->after('finalizada_em');
            $table->foreignUuid('submetida_director_por')->nullable()->after('submetida_director_em')
                ->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::table('pauta_status', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submetida_director_por');
            $table->dropColumn('submetida_director_em');
        });
    }
};