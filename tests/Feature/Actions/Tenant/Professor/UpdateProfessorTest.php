<?php

use App\Actions\Tenant\Professor\UpdateProfessor;
use App\Models\Tenant\Professor;
use App\Models\Tenant\User;
use App\Notifications\Professor\ProfessorDadosActualizadosNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('notifies the professor when profile data changes', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $professor = Professor::create([
        'user_id' => $user->id,
        'especialidade' => 'Matemática',
        'nivel_academico' => 'Licenciatura',
    ]);

    app(UpdateProfessor::class)->handle($professor, [
        'nome' => $user->nome,
        'email' => $user->email,
        'bi' => $user->bi,
        'telefone' => $user->telefone,
        'especialidade' => 'Física',
        'nivel_academico' => 'Mestrado',
    ]);

    $this->assertDatabaseHas('professores', [
        'id' => $professor->id,
        'especialidade' => 'Física',
        'nivel_academico' => 'Mestrado',
    ]);

    Notification::assertSentTo(
        $user,
        ProfessorDadosActualizadosNotification::class,
        fn (ProfessorDadosActualizadosNotification $notification): bool => $notification->camposAlterados === [
            'especialidade',
            'nivel_academico',
        ],
    );
});

test('does not notify the professor when submitted profile data is unchanged', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $professor = Professor::create([
        'user_id' => $user->id,
        'especialidade' => 'Matemática',
        'nivel_academico' => 'Licenciatura',
    ]);

    app(UpdateProfessor::class)->handle($professor, [
        'nome' => $user->nome,
        'email' => $user->email,
        'bi' => $user->bi,
        'telefone' => $user->telefone,
        'especialidade' => 'Matemática',
        'nivel_academico' => 'Licenciatura',
    ]);

    expect(Notification::sent($user, ProfessorDadosActualizadosNotification::class))->toBeEmpty();
});
