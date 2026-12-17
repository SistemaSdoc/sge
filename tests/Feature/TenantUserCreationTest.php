<?php

use App\Actions\Tenant\User\CreateUser;
use App\Actions\Tenant\User\UpdateUser;
use App\Models\Tenant\Candidato;
use App\Models\Tenant\Professor;
use App\Models\Tenant\User;
use App\Notifications\Professor\ProfessorDadosActualizadosNotification;
use App\Notifications\User\EmailAlteradoNotification;
use App\Notifications\User\UserCriadoNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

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
});

test('it creates a professor user profile and sends credentials notification', function () {
    Notification::fake();

    Role::findOrCreate('Professor', 'tenant');

    $user = User::factory()->create([
        'nome' => 'Admin Teste',
        'email' => 'admin@teste.local',
        'instituicao_id' => null,
    ]);

    $created = app(CreateUser::class)->handle([
        'nome' => 'Maria Professora',
        'email' => 'maria.professora@teste.local',
        'telefone' => '912345678',
        'password' => 'secret123',
        'roles' => ['Professor'],
        'instituicao_id' => $user->instituicao_id,
    ]);

    expect($created)->toBeInstanceOf(User::class)
        ->and($created->hasRole('Professor'))->toBeTrue();

    $this->assertDatabaseHas('users', ['email' => 'maria.professora@teste.local']);
    $this->assertDatabaseHas('professores', ['user_id' => $created->id]);

    $notifications = Notification::sent($created, UserCriadoNotification::class);

    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->passwordPlain)->toBe('secret123')
        ->and($notifications->first()->via($created))->toBe(['database', 'mail']);
});

test('changing an email sends an email-change notification to the new address', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'nome' => 'Utilizador Alterado',
        'email' => 'email-antigo@teste.local',
    ]);

    app(UpdateUser::class)->handle(
        $user,
        ['nome' => 'Utilizador Alterado', 'email' => 'email-novo@teste.local'],
        $user,
    );

    Notification::assertSentTo(
        $user,
        EmailAlteradoNotification::class,
        function (EmailAlteradoNotification $notification): bool {
            return $notification->user->email === 'email-novo@teste.local'
                && filled($notification->passwordPlain)
                && in_array('mail', $notification->via($notification->user), true);
        },
    );
});

test('a director cannot remove their own role when updating their user profile', function (): void {
    $directorRole = Role::findOrCreate('Director', 'tenant');

    $director = User::factory()->create([
        'nome' => 'Director Teste',
        'email' => 'director.self-update@test.local',
        'instituicao_id' => null,
    ]);
    $director->assignRole($directorRole);

    expect(fn () => app(UpdateUser::class)->handle(
        $director,
        ['nome' => 'Director Alterado', 'roles' => []],
        $director,
    ))->toThrow(AuthorizationException::class);

    expect($director->fresh()->hasRole('Director'))->toBeTrue()
        ->and($director->fresh()->nome)->toBe('Director Teste');
});

test('profile updates without roles preserve the existing roles', function (): void {
    $directorRole = Role::findOrCreate('Director', 'tenant');
    $director = User::factory()->create([
        'nome' => 'Director Teste',
        'email' => 'director.roles-omitted@test.local',
    ]);
    $director->assignRole($directorRole);

    $updated = app(UpdateUser::class)->handle(
        $director,
        ['nome' => 'Director Actualizado'],
        $director,
    );

    expect($updated->hasRole('Director'))
        ->toBeTrue()
        ->and($updated->nome)->toBe('Director Actualizado');
});

test('editing a student user also updates the linked candidate profile', function (): void {
    $alunoRole = Role::findOrCreate('Aluno', 'tenant');
    $user = User::factory()->create([
        'nome' => 'Nome Antigo',
        'email' => 'aluno-antigo@teste.local',
        'telefone' => '900000001',
    ]);
    $user->assignRole($alunoRole);

    $candidato = Candidato::create([
        'user_id' => $user->id,
        'nome' => 'Nome Antigo',
        'bi' => 'BI-ALUNO-001',
        'numero_estudante' => 'EST-ALUNO-001',
        'email' => 'aluno-antigo@teste.local',
        'telefone' => '900000001',
    ]);

    app(UpdateUser::class)->handle(
        $user,
        [
            'nome' => 'Nome Atualizado',
            'email' => 'aluno-atualizado@teste.local',
            'telefone' => '900000002',
        ],
        $user,
    );

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'nome' => 'Nome Atualizado',
        'email' => 'aluno-atualizado@teste.local',
        'telefone' => '900000002',
    ]);
    $this->assertDatabaseHas('candidatos', [
        'id' => $candidato->id,
        'nome' => 'Nome Atualizado',
        'email' => 'aluno-atualizado@teste.local',
        'telefone' => '900000002',
        'bi' => 'BI-ALUNO-001',
    ]);
});

test('editing a professor user notifies the professor about changed profile data', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'nome' => 'Professor Antigo',
        'email' => 'professor@teste.local',
        'telefone' => '900000001',
    ]);
    Professor::create(['user_id' => $user->id]);

    app(UpdateUser::class)->handle(
        $user,
        [
            'nome' => 'Professor Atualizado',
            'email' => 'professor@teste.local',
            'telefone' => '900000001',
        ],
        $user,
    );

    Notification::assertSentTo(
        $user,
        ProfessorDadosActualizadosNotification::class,
        fn (ProfessorDadosActualizadosNotification $notification): bool => $notification->camposAlterados === ['nome'],
    );
});
