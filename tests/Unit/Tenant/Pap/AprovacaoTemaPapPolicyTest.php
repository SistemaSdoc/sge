<?php

use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Professor;
use App\Models\Tenant\TrabalhoPap;
use App\Models\Tenant\User;
use App\Policies\Tenant\GrupoPapPolicy as RegisteredGrupoPapPolicy;
use App\Policies\Tenant\Pap\AprovacaoTemaPapPolicy;
use App\Policies\Tenant\Pap\TrabalhoPapPolicy;

it('denies tutor decisions when the group has no tutor and the user has no professor profile', function (): void {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('Secretario do Curso')->andReturnFalse();
    $user->setRelation('professor', null);

    $grupoPap = (new GrupoPap)->forceFill([
        'professor_tutor_id' => null,
        'status_aprovacao' => GrupoPap::APROVACAO_SUBMETIDO,
    ]);
    $policies = [new RegisteredGrupoPapPolicy, new AprovacaoTemaPapPolicy];

    foreach ($policies as $policy) {
        expect($policy->aprovarComoTutor($user, $grupoPap))->toBeFalse()
            ->and($policy->solicitarMelhoriaComoTutor($user, $grupoPap))->toBeFalse();
    }

    expect((new AprovacaoTemaPapPolicy)->verCorrecoesComoTutor($user, $grupoPap))->toBeFalse();
});

it('allows tutor decisions for the professor assigned to a submitted group', function (): void {
    $professor = (new Professor)->forceFill(['id' => 'professor-1']);
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('Secretario do Curso')->andReturnFalse();
    $user->setRelation('professor', $professor);

    $grupoPap = (new GrupoPap)->forceFill([
        'professor_tutor_id' => 'professor-1',
        'status_aprovacao' => GrupoPap::APROVACAO_SUBMETIDO,
    ]);
    $policies = [new RegisteredGrupoPapPolicy, new AprovacaoTemaPapPolicy];

    foreach ($policies as $policy) {
        expect($policy->aprovarComoTutor($user, $grupoPap))->toBeTrue()
            ->and($policy->solicitarMelhoriaComoTutor($user, $grupoPap))->toBeTrue();
    }

    expect((new AprovacaoTemaPapPolicy)->verCorrecoesComoTutor($user, $grupoPap))->toBeTrue();
});

it('denies work tutor actions when the group has no tutor and the user has no professor profile', function (): void {
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('Secretario do Curso')->andReturnFalse();
    $user->setRelation('professor', null);

    $trabalho = Mockery::mock(TrabalhoPap::class)->makePartial();
    $trabalho->shouldReceive('podeSerAnalisadoPeloTutor')->andReturnTrue();
    $grupoPap = (new GrupoPap)->forceFill(['professor_tutor_id' => null]);
    $grupoPap->setRelation('trabalhoPap', $trabalho);

    foreach ([new RegisteredGrupoPapPolicy, new TrabalhoPapPolicy] as $policy) {
        expect($policy->aprovarTrabalhoComoTutor($user, $grupoPap))->toBeFalse()
            ->and($policy->solicitarCorrecaoTrabalhoComoTutor($user, $grupoPap))->toBeFalse();
    }
});

it('allows work tutor actions for the professor assigned to the group', function (): void {
    $professor = (new Professor)->forceFill(['id' => 'professor-1']);
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->with('Secretario do Curso')->andReturnFalse();
    $user->setRelation('professor', $professor);

    $trabalho = Mockery::mock(TrabalhoPap::class)->makePartial();
    $trabalho->shouldReceive('podeSerAnalisadoPeloTutor')->andReturnTrue();
    $grupoPap = (new GrupoPap)->forceFill(['professor_tutor_id' => 'professor-1']);
    $grupoPap->setRelation('trabalhoPap', $trabalho);

    foreach ([new RegisteredGrupoPapPolicy, new TrabalhoPapPolicy] as $policy) {
        expect($policy->aprovarTrabalhoComoTutor($user, $grupoPap))->toBeTrue()
            ->and($policy->solicitarCorrecaoTrabalhoComoTutor($user, $grupoPap))->toBeTrue();
    }
});

it('does not grant work downloads through a null tutor match', function (): void {
    $user = Mockery::mock(User::class)->makePartial();
    $user->setRelation('professor', null);
    $user->shouldReceive('can')->with('grupopap.view')->andReturnFalse();

    $elementos = Mockery::mock();
    $elementos->shouldReceive('whereHas')->twice()->andReturnSelf();
    $elementos->shouldReceive('exists')->twice()->andReturnFalse();

    $grupoPap = Mockery::mock(GrupoPap::class)->makePartial();
    $grupoPap->forceFill(['professor_tutor_id' => null]);
    $grupoPap->setRelation('trabalhoPap', new TrabalhoPap);
    $grupoPap->shouldReceive('elementos')->twice()->andReturn($elementos);

    foreach ([new RegisteredGrupoPapPolicy, new TrabalhoPapPolicy] as $policy) {
        expect($policy->downloadVersaoTrabalho($user, $grupoPap))->toBeFalse();
    }
});

it('allows work downloads for the professor assigned as tutor', function (): void {
    $professor = (new Professor)->forceFill(['id' => 'professor-1']);
    $user = Mockery::mock(User::class)->makePartial();
    $user->setRelation('professor', $professor);

    $elementos = Mockery::mock();
    $elementos->shouldReceive('whereHas')->twice()->andReturnSelf();
    $elementos->shouldReceive('exists')->twice()->andReturnFalse();

    $grupoPap = Mockery::mock(GrupoPap::class)->makePartial();
    $grupoPap->forceFill(['professor_tutor_id' => 'professor-1']);
    $grupoPap->setRelation('trabalhoPap', new TrabalhoPap);
    $grupoPap->shouldReceive('elementos')->twice()->andReturn($elementos);

    foreach ([new RegisteredGrupoPapPolicy, new TrabalhoPapPolicy] as $policy) {
        expect($policy->downloadVersaoTrabalho($user, $grupoPap))->toBeTrue();
    }
});
