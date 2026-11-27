<?php

use App\Models\Tenant\ElementoGrupoPap;

it('rounds and exposes individual grades as integers', function (string $input, int $expected): void {
    $elemento = new ElementoGrupoPap;
    $elemento->nota_individual = $input;

    expect($elemento->getAttributes()['nota_individual'])->toBe($expected)
        ->and($elemento->nota_individual)->toBe($expected);
})->with([
    'rounds down below five' => ['5.4', 5],
    'rounds half up' => ['5.5', 6],
    'removes trailing decimal zeros' => ['3.00', 3],
]);

it('rounds legacy decimal grades when reading the model', function (string $stored, int $expected): void {
    $elemento = new ElementoGrupoPap;
    $elemento->setRawAttributes(['nota_individual' => $stored]);

    expect($elemento->nota_individual)->toBe($expected);
})->with([
    'legacy grade rounds down' => ['5.4', 5],
    'legacy grade rounds half up' => ['5.5', 6],
]);
