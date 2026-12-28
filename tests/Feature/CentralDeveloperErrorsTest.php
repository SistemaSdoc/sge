<?php

use App\Models\Central\DeveloperErrorEvent;
use App\Models\Central\Tenant;
use App\Models\Central\User;
use App\Services\Central\DeveloperErrorRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

uses(RefreshDatabase::class);

it('records server exceptions centrally with tenant context and redacted messages', function (): void {
    $tenant = Tenant::create([
        'id' => 'developer-errors-'.Str::uuid7(),
        'status' => 'active',
        'instituicao_nome' => 'Escola de Teste',
    ]);

    tenancy()->initialize($tenant);

    try {
        report(new RuntimeException('Falha para pessoa@example.test; token=secret-value'));
    } finally {
        tenancy()->end();
    }

    $event = DeveloperErrorEvent::query()->sole();

    expect($event->status_code)->toBe(500)
        ->and($event->tenant_id)->toBe($tenant->id)
        ->and($event->tenant_name)->toBe('Escola de Teste')
        ->and($event->message)->toContain('[redigido]')
        ->and($event->message)->toContain('[email redigido]')
        ->and($event->message)->not->toContain('secret-value')
        ->and($event->message)->not->toContain('pessoa@example.test');
});

it('does not store expected client errors in the developer error list', function (): void {
    app(DeveloperErrorRecorder::class)->record(
        new NotFoundHttpException('Página inexistente.'),
        Request::create('/missing-resource'),
    );

    expect(DeveloperErrorEvent::query()->count())->toBe(0);
});

it('filters developer errors by tenant and status code', function (): void {
    $tenant = Tenant::create([
        'id' => 'developer-errors-filter-'.Str::uuid7(),
        'status' => 'active',
        'instituicao_nome' => 'Escola Filtrada',
    ]);

    DeveloperErrorEvent::factory()->create([
        'tenant_id' => $tenant->id,
        'tenant_name' => $tenant->instituicao_nome,
        'status_code' => 503,
        'message' => 'Base de dados temporariamente indisponível.',
    ]);
    DeveloperErrorEvent::factory()->create([
        'tenant_id' => $tenant->id,
        'tenant_name' => $tenant->instituicao_nome,
        'status_code' => 500,
        'message' => 'Erro interno.',
    ]);

    $developer = User::factory()->create(['email_verified_at' => now()]);
    $developer->assignRole(Role::findOrCreate('Developer', 'web'));

    $this->actingAs($developer, 'web')
        ->get(route('central.dashboard.development.index', [
            'tenant' => $tenant->id,
            'status_code' => 503,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('errorEvents.total', 1)
            ->where('errorEvents.data.0.status_code', 503)
            ->where('errorEvents.data.0.tenant_name', 'Escola Filtrada'));
});

it('removes events older than the configured ninety-day retention period', function (): void {
    $now = CarbonImmutable::parse('2026-12-15 10:00:00');
    travelTo($now);

    $expiredEvent = DeveloperErrorEvent::factory()->create([
        'occurred_at' => $now->subDays(91),
    ]);
    $boundaryEvent = DeveloperErrorEvent::factory()->create([
        'occurred_at' => $now->subDays(90),
    ]);
    $recentEvent = DeveloperErrorEvent::factory()->create([
        'occurred_at' => $now->subDays(10),
    ]);

    $this->artisan('developer-errors:prune')->assertSuccessful();

    $this->assertModelMissing($expiredEvent);
    $this->assertModelExists($boundaryEvent);
    $this->assertModelExists($recentEvent);

    travelBack();
});
