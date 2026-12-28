<?php

use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\Documento;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\ItemPagavel;
use App\Models\Tenant\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    Artisan::call('migrate:fresh', [
        '--database' => 'sqlite',
        '--path' => database_path('migrations/tenant'),
        '--realpath' => true,
        '--no-interaction' => true,
    ]);

    $this->instituicaoA = Instituicao::create([
        'nome' => 'Instituição A',
        'sigla' => 'IA',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $this->instituicaoB = Instituicao::create([
        'nome' => 'Instituição B',
        'sigla' => 'IB',
        'tipo' => 'instituto',
        'status' => 1,
    ]);

    $this->director = User::factory()->create([
        'instituicao_id' => $this->instituicaoA->id,
        'email_verified_at' => now(),
    ]);

    $role = Role::findOrCreate('Director', 'tenant');
    $permission = Permission::findOrCreate('documentos.exportar', 'tenant');

    $role->givePermissionTo($permission);
    $this->director->assignRole($role);

    $this->item = ItemPagavel::create([
        'instituicao_id' => $this->instituicaoA->id,
        'nome' => 'Declaração de teste',
        'tipo' => 'documento',
        'valor' => 0,
        'frequencia' => 'unico',
        'ativo' => true,
    ]);

    $this->documento = Documento::create([
        'item_pagavel_id' => $this->item->id,
        'instituicao_id' => $this->instituicaoA->id,
        'subtipo' => 'declaracao_sem_notas',
        'ativo' => true,
    ]);

    $this->alunoId = (string) Str::uuid();

    $inscricaoId = (string) Str::uuid();

    // O teste não precisa de uma cadeia académica completa:
    // o controller deve rejeitar o aluno pelo instituicao_id
    // antes de carregar as relações da inscrição.
    Schema::withoutForeignKeyConstraints(function () use ($inscricaoId): void {
        DB::table('inscricoes')->insert([
            'id' => $inscricaoId,
            'curso_classe_turno_id' => (string) Str::uuid(),
            'candidato_id' => (string) Str::uuid(),
            'ano_lectivo_id' => (string) Str::uuid(),
            'status' => 'aprovado',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('alunos')->insert([
            'id' => $this->alunoId,
            'inscricao_id' => $inscricaoId,
            'user_id' => null,
            'instituicao_id' => $this->instituicaoB->id,
            'numero_processo' => 'TESTE-001',
            'situacao' => 'activo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });
});

test('director não consegue exportar documento para aluno de outra instituição', function (): void {
    $response = $this->actingAs($this->director, 'tenant')
        ->get(route('tenant.dashboard.documentos.exportar', [
            'item_pagavel_id' => $this->item->id,
            'aluno_id' => $this->alunoId,
        ]));

    $response->assertNotFound();

    expect(
        AuditEvent::query()
            ->where('action', AuditEvent::ACTION_DOCUMENT_ISSUED)
            ->count()
    )->toBe(0);
});
