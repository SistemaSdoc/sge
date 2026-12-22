<?php

use App\Models\Central\TipoDocumento;
use App\Models\Central\User;
use Database\Seeders\Central\TipoDocumentoSeeder;
use Spatie\Permission\Models\Role;

function centralTipoDocumentoAdmin(): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $user->assignRole(Role::firstOrCreate([
        'name' => 'SuperAdmin',
        'guard_name' => 'web',
    ]));

    return $user;
}

it('allows superadmins to create, edit, and deactivate document types without changing their code', function (): void {
    $admin = centralTipoDocumentoAdmin();

    $this->actingAs($admin, 'web')
        ->post(route('central.dashboard.tipos-documentos.store'), [
            'codigo' => 'declaracao_especial',
            'nome' => 'Declaração Especial',
            'categoria' => 'sem_notas',
            'descricao' => 'Documento especial de teste.',
            'ativo' => true,
        ])
        ->assertRedirect(route('central.dashboard.tipos-documentos.index'));

    $tipoDocumento = TipoDocumento::query()->where('codigo', 'declaracao_especial')->firstOrFail();

    $this->actingAs($admin, 'web')
        ->put(route('central.dashboard.tipos-documentos.update', $tipoDocumento), [
            'codigo' => 'codigo_alterado',
            'nome' => 'Nome alterado',
            'categoria' => 'com_notas',
            'descricao' => 'Descrição alterada.',
            'ativo' => false,
        ])
        ->assertSessionHasErrors('codigo');

    $this->actingAs($admin, 'web')
        ->put(route('central.dashboard.tipos-documentos.update', $tipoDocumento), [
            'nome' => 'Nome alterado',
            'categoria' => 'com_notas',
            'descricao' => 'Descrição alterada.',
            'ativo' => false,
        ])
        ->assertRedirect(route('central.dashboard.tipos-documentos.index'));

    expect($tipoDocumento->fresh()->codigo)->toBe('declaracao_especial')
        ->and($tipoDocumento->fresh()->nome)->toBe('Nome alterado')
        ->and($tipoDocumento->fresh()->categoria)->toBe('com_notas')
        ->and($tipoDocumento->fresh()->ativo)->toBeFalse();
});

it('seeds only supported document codes including declaration without notes', function (): void {
    (new TipoDocumentoSeeder)->run();

    expect(TipoDocumento::query()->where('codigo', 'declaracao_sem_notas')->exists())->toBeTrue()
        ->and(TipoDocumento::query()->where('codigo', 'declaracao_com_notas')->exists())->toBeTrue()
        ->and(TipoDocumento::query()->where('codigo', 'declaracao')->exists())->toBeFalse();
});

it('provides document type categories on the central index', function (): void {
    $admin = centralTipoDocumentoAdmin();

    $this->actingAs($admin, 'web')
        ->get(route('central.dashboard.tipos-documentos.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('central/tipos-documentos/index')
            ->where('categorias.nao_aplicavel', 'Não aplicável')
        );
});

it('forbids users without the superadmin role from viewing document types', function (): void {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user, 'web')
        ->get(route('central.dashboard.tipos-documentos.index'))
        ->assertForbidden();
});
