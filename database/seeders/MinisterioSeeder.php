<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class MinisterioSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'ministerio', 'guard_name' => 'web']);
    }
}
