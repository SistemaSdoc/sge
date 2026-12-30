<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $campos = ['mt1', 'mt2', 'mt3', 'mfd'];

    public function up(): void
    {
        foreach (['import_rows', 'historico_notas'] as $tabela) {
            foreach ($this->campos as $campo) {
                DB::statement(
                    "UPDATE `{$tabela}` SET `{$campo}` = ROUND(`{$campo}`, 0) WHERE `{$campo}` IS NOT NULL"
                );

                DB::statement(
                    "ALTER TABLE `{$tabela}` MODIFY `{$campo}` INT NULL"
                );
            }
        }
    }

    public function down(): void
    {
        foreach (['import_rows', 'historico_notas'] as $tabela) {
            foreach ($this->campos as $campo) {
                $precisao = $tabela === 'import_rows' ? 8 : 5;

                DB::statement(
                    "ALTER TABLE `{$tabela}` MODIFY `{$campo}` DECIMAL({$precisao}, 2) NULL"
                );
            }
        }
    }
};
