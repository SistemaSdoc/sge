<?php

use App\Models\Tenant\Aula;
use App\Models\Tenant\Professor;
use App\Models\Tenant\User;
use App\Policies\Tenant\AulaPolicy;

it('allows a professor to delete a draft lesson they currently or originally owned', function (string $ownershipField): void {
    $professor = new Professor;
    $professor->id = 'professor-1';

    $user = Mockery::mock(User::class)->makePartial();
    $user->setRelation('professor', $professor);
    $user->shouldReceive('hasRole')->with('Director')->andReturnFalse();
    $user->shouldReceive('hasRole')->with('Professor')->andReturnTrue();

    $aula = new Aula;
    $aula->estado = 'rascunho';
    $aula->{$ownershipField} = 'professor-1';

    expect((new AulaPolicy)->delete($user, $aula))->toBeTrue();
})->with([
    'current professor' => 'professor_id',
    'original professor' => 'professor_original_id',
]);

it('denies a professor from deleting another professors draft lesson', function (): void {
    $professor = new Professor;
    $professor->id = 'professor-1';

    $user = Mockery::mock(User::class)->makePartial();
    $user->setRelation('professor', $professor);
    $user->shouldReceive('hasRole')->with('Director')->andReturnFalse();
    $user->shouldReceive('hasRole')->with('Professor')->andReturnTrue();

    $aula = new Aula;
    $aula->estado = 'rascunho';
    $aula->professor_id = 'professor-2';

    expect((new AulaPolicy)->delete($user, $aula))->toBeFalse();
});

it('denies a professor from deleting a published lesson they own', function (): void {
    $professor = new Professor;
    $professor->id = 'professor-1';

    $user = Mockery::mock(User::class)->makePartial();
    $user->setRelation('professor', $professor);
    $user->shouldReceive('hasRole')->with('Director')->andReturnFalse();
    $user->shouldReceive('hasRole')->with('Professor')->andReturnTrue();

    $aula = new Aula;
    $aula->estado = 'publicado';
    $aula->professor_id = 'professor-1';

    expect((new AulaPolicy)->delete($user, $aula))->toBeFalse();
});
