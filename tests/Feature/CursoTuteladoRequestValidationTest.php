<?php

use App\Http\Requests\Tenant\CursoTutelado\StoreCursoTuteladoRequest;
use App\Http\Requests\Tenant\CursoTutelado\UpdateCursoTuteladoRequest;
use App\Http\Requests\Tenant\ElementosGrupoPap\ActualizarNotaRequest;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

it('normalizes tutela propria to an empty tutor id before validation', function () {
    $request = new StoreCursoTuteladoRequest;
    $request->merge([
        'curso_id' => null,
        'nome' => 'Curso Teste',
        'duracao_anos' => 4,
        'nivel_ensino_id' => '00000000-0000-0000-0000-000000000001',
        'classe_ids' => ['00000000-0000-0000-0000-000000000002'],
        'tenant_tutor_id' => 'propria',
    ]);

    $method = new ReflectionMethod(StoreCursoTuteladoRequest::class, 'prepareForValidation');
    $method->setAccessible(true);
    $method->invoke($request);

    expect($request->input('tenant_tutor_id'))->toBe('');
});

it('does not expose central course fields in the update contract', function () {
    $rules = (new UpdateCursoTuteladoRequest)->rules();

    expect($rules)->toHaveKeys(['tenant_tutor_id', 'nivel_ensino_id', 'classes'])
        ->not->toHaveKeys(['nome', 'duracao_anos']);
});

it('rounds notes to the nearest integer and flashes out-of-range values', function () {
    /** @var TestCase $test */
    $test = $this;

    Route::middleware('web')->put('/_tests/pap/nota', function (ActualizarNotaRequest $request) {
        return response()->json($request->validated());
    });

    $test->from('/_tests/pap/nota')
        ->put('/_tests/pap/nota', ['nota_individual' => '5.5'])
        ->assertOk()
        ->assertJsonPath('nota_individual', '6');

    $test->put('/_tests/pap/nota', ['nota_individual' => '5.4'])
        ->assertOk()
        ->assertJsonPath('nota_individual', '5');

    $test->put('/_tests/pap/nota', ['nota_individual' => '3.00'])
        ->assertOk()
        ->assertJsonPath('nota_individual', '3');

    $test->from('/_tests/pap/nota')
        ->put('/_tests/pap/nota', ['nota_individual' => '-0.1'])
        ->assertRedirect()
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'error',
            'message' => 'A nota individual deve ser no mínimo 0.',
        ]);
});
