<?php

use App\Models\Central\Tenant;
use App\Models\Central\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenantDatabasePaths = [];
});

afterEach(function (): void {
    tenancy()->end();
    DB::purge('tenant');

    foreach ($this->tenantDatabasePaths as $path) {
        File::delete($path);
    }
});

it('shows filtered events from every tenant to the central superadmin', function (): void {
    $createTenantWithEvent = function (string $id, string $name, string $action, string $occurredAt): Tenant {
        $tenant = Tenant::create([
            'id' => $id,
            'status' => 'active',
            'instituicao_nome' => $name,
        ]);
        $databasePath = database_path($tenant->database()->getName());
        DB::purge('tenant');
        File::put($databasePath, '');
        $this->tenantDatabasePaths[] = $databasePath;

        $tenant->run(function () use ($action, $occurredAt): void {
            Schema::connection('tenant')->create('audit_events', function ($table): void {
                $table->string('id')->primary();
                $table->string('action', 80);
                $table->string('actor_name')->nullable();
                $table->string('actor_email')->nullable();
                $table->string('subject_label')->nullable();
                $table->json('changes')->nullable();
                $table->string('ip_address')->nullable();
                $table->timestamp('occurred_at');
            });

            DB::connection('tenant')->table('audit_events')->insert([
                'id' => (string) Str::uuid7(),
                'action' => $action,
                'actor_name' => 'Diretor de Teste',
                'actor_email' => 'director@test.local',
                'subject_label' => 'Registo de teste',
                'changes' => json_encode(['status' => ['before' => 'aberto', 'after' => 'fechado']]),
                'ip_address' => '192.0.2.10',
                'occurred_at' => $occurredAt,
            ]);
        });

        return $tenant;
    };

    $olderTenant = $createTenantWithEvent(
        'central-audit-older-'.Str::uuid7(),
        'Escola Mais Antiga',
        'lessons.created',
        '2026-12-10 10:00:00',
    );
    $newerTenant = $createTenantWithEvent(
        'central-audit-newer-'.Str::uuid7(),
        'Escola Mais Recente',
        'users.created',
        '2026-12-11 10:00:00',
    );

    $superAdmin = User::factory()->create(['email_verified_at' => now()]);
    $superAdmin->assignRole(Role::create([
        'name' => 'SuperAdmin',
        'guard_name' => 'web',
    ]));

    $this->actingAs($superAdmin, 'web')
        ->get(route('central.dashboard.auditoria.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('central/auditoria/index')
            ->where('events.total', 2)
            ->where('events.data.0.tenant_name', 'Escola Mais Recente')
            ->where('events.data.1.tenant_name', 'Escola Mais Antiga')
            ->has('tenants', 2));

    $this->actingAs($superAdmin, 'web')
        ->get(route('central.dashboard.auditoria.index', [
            'tenant' => $newerTenant->id,
            'category' => 'users',
            'action' => 'users.created',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.total', 1)
            ->where('events.data.0.tenant_id', $newerTenant->id)
            ->where('events.data.0.action_label', 'Utilizador criado')
            ->where('events.data.0.changes.status.after', 'fechado'));
});

it('reports tenants whose audit table has not been created', function (): void {
    $tenant = Tenant::create([
        'id' => 'central-audit-no-table-'.Str::uuid7(),
        'status' => 'active',
        'instituicao_nome' => 'Escola sem migração',
    ]);
    $databasePath = database_path($tenant->database()->getName());
    File::put($databasePath, '');
    $this->tenantDatabasePaths[] = $databasePath;

    $superAdmin = User::factory()->create(['email_verified_at' => now()]);
    $superAdmin->assignRole(Role::create([
        'name' => 'SuperAdmin',
        'guard_name' => 'web',
    ]));

    $this->actingAs($superAdmin, 'web')
        ->get(route('central.dashboard.auditoria.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.total', 0)
            ->where('unavailableTenants.0.id', $tenant->id)
            ->where('unavailableTenants.0.name', 'Escola sem migração')
            ->where('unavailableTenants.0.reason', 'A tabela de auditoria ainda não foi criada.'));
});

it('redirects guests to the central login before showing audit events', function (): void {
    $this->get(route('central.dashboard.auditoria.index'))
        ->assertRedirect(route('central.login'));
});

it('forbids central users without the superadmin role from viewing audit events', function (): void {
    $centralUser = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($centralUser, 'web')
        ->get(route('central.dashboard.auditoria.index'))
        ->assertForbidden();
});
