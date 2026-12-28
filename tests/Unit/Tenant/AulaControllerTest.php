<?php

use App\Http\Controllers\Tenant\AulaController;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\Aula;
use App\Models\Tenant\User;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Auth\Access\Response as AccessResponse;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

it('redirects a canceled lesson from edit to its detail page', function (): void {
    $user = new User;
    $user->id = 'user-1';

    $aula = Mockery::mock(Aula::class)->makePartial();
    $aula->id = 'aula-1';
    $aula->professor_id = 'professor-1';
    $aula->estado = 'rascunho';
    $aula->observacoes = null;
    $aula->setRelation('turma', (object) ['nome' => 'Turma A']);
    $aula->setRelation('disciplina', (object) ['nome' => 'Matemática']);
    $aula->shouldReceive('update')
        ->once()
        ->andReturnUsing(function (array $attributes) use ($aula): bool {
            $aula->forceFill($attributes);

            return true;
        });

    $request = Request::create(
        route('tenant.dashboard.professor.aulas.cancelar', $aula),
        'POST',
        ['observacoes' => 'Aula cancelada pelo professor.'],
    );
    $request->setUserResolver(fn (?string $guard = null): User => $user);

    $gate = Mockery::mock(GateContract::class);
    $gate->shouldReceive('authorize')
        ->once()
        ->with('cancelar', $aula)
        ->andReturn(AccessResponse::allow());
    app()->instance(GateContract::class, $gate);

    DB::shouldReceive('transaction')
        ->once()
        ->andReturnUsing(fn (callable $callback) => $callback());

    $auditLogger = Mockery::mock(TenantAuditLogger::class);
    $auditLogger->shouldReceive('record')->once()->andReturn(new AuditEvent);

    $response = app(AulaController::class)->cancelar($request, $aula, $auditLogger);

    expect($response->getTargetUrl())
        ->toBe(route('tenant.dashboard.aulas.show', $aula));
});
