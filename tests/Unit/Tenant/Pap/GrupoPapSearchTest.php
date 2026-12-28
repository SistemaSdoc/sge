<?php

use App\Models\Tenant\GrupoPap;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

afterEach(fn () => DB::purge('pap_search_test'));

test('PAP group search matches the tutor name', function () {
    config([
        'database.connections.pap_search_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
    ]);

    DB::purge('pap_search_test');

    $schema = Schema::connection('pap_search_test');
    $schema->create('users', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('nome');
        $table->softDeletes();
    });
    $schema->create('professores', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('user_id');
        $table->softDeletes();
    });
    $schema->create('grupo_pap', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('nome_grupo')->nullable();
        $table->string('tema_grupo')->nullable();
        $table->string('professor_tutor_id')->nullable();
    });

    $database = DB::connection('pap_search_test');
    $database->table('users')->insert([
        'id' => 'user-tutor',
        'nome' => 'Joaquim Marcial',
    ]);
    $database->table('professores')->insert([
        'id' => 'professor-tutor',
        'user_id' => 'user-tutor',
    ]);
    $database->table('grupo_pap')->insert([
        'id' => 'grupo-com-tutor',
        'professor_tutor_id' => 'professor-tutor',
        'nome_grupo' => 'Grupo Alfa',
        'tema_grupo' => 'Sistema de votação',
    ]);
    $database->table('grupo_pap')->insert([
        'id' => 'grupo-sem-tutor',
        'nome_grupo' => 'Grupo Beta',
        'tema_grupo' => 'Plataforma digital',
    ]);

    $grupoPap = (new GrupoPap)->setConnection('pap_search_test');
    $gruposEncontrados = $grupoPap->newQuery()->search('Joaquim')->pluck('id')->all();

    expect($gruposEncontrados)->toBe(['grupo-com-tutor']);
});
