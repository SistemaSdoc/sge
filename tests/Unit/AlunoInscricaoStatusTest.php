<?php

use App\Models\Tenant\Aluno;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Config::set('database.default', 'sqlite');
    Config::set('database.connections.sqlite.database', ':memory:');
    DB::purge('sqlite');

    Schema::create('inscricoes', function ($table): void {
        $table->string('id')->primary();
        $table->string('candidato_id')->nullable();
        $table->string('status');
    });

    Schema::create('alunos', function ($table): void {
        $table->string('id')->primary();
        $table->string('inscricao_id');
        $table->string('matricula')->nullable();
        $table->string('numero_processo')->nullable();
        $table->timestamp('deleted_at')->nullable();
    });

    Schema::create('candidatos', function ($table): void {
        $table->string('id')->primary();
        $table->string('nome');
        $table->string('bi')->nullable();
        $table->string('email')->nullable();
        $table->string('telefone')->nullable();
        $table->timestamp('deleted_at')->nullable();
    });
});

afterEach(function (): void {
    Schema::dropIfExists('alunos');
    Schema::dropIfExists('inscricoes');
    Schema::dropIfExists('candidatos');
});

it('excludes students with cancelled enrollments from active enrollment queries', function (): void {
    $inscricaoActivaId = (string) Str::uuid();
    $inscricaoCanceladaId = (string) Str::uuid();
    $alunoActivoId = (string) Str::uuid();
    $alunoCanceladoId = (string) Str::uuid();

    DB::table('inscricoes')->insert([
        ['id' => $inscricaoActivaId, 'status' => 'aprovado'],
        ['id' => $inscricaoCanceladaId, 'status' => 'cancelado'],
    ]);
    DB::table('alunos')->insert([
        ['id' => $alunoActivoId, 'inscricao_id' => $inscricaoActivaId],
        ['id' => $alunoCanceladoId, 'inscricao_id' => $inscricaoCanceladaId],
    ]);

    $alunos = Aluno::inscricaoNaoCancelada()->pluck('id')->all();

    expect($alunos)->toBe([$alunoActivoId]);
});

it('searches students by their candidate name', function (): void {
    $candidatoId = (string) Str::uuid();
    $inscricaoId = (string) Str::uuid();
    $alunoId = (string) Str::uuid();

    DB::table('candidatos')->insert([
        'id' => $candidatoId,
        'nome' => 'Marta João',
    ]);
    DB::table('inscricoes')->insert([
        'id' => $inscricaoId,
        'candidato_id' => $candidatoId,
        'status' => 'aprovado',
    ]);
    DB::table('alunos')->insert([
        'id' => $alunoId,
        'inscricao_id' => $inscricaoId,
        'matricula' => 'MAT-01',
        'numero_processo' => '00001',
    ]);

    expect(Aluno::query()->search('Marta')->pluck('id')->all())->toBe([$alunoId]);
});
