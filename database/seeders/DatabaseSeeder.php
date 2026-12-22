<?php

namespace Database\Seeders;

use Database\Seeders\Central\AnoLectivoSeeder;
use Database\Seeders\Central\TipoDocumentoSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // AnoLectivoSeeder::class,
            // PAPÉIS E PERMISSÕES
            TipoDocumentoSeeder::class,
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
            DisciplinaSeeder::class,

            // USUÁRIOS
            SuperAdminSeeder::class,
        ]);
    }
}
