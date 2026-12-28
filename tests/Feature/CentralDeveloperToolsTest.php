<?php

use App\Models\Central\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

function developerToolsUser(string $role = 'Developer'): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

it('allows developers to open the diagnostic hub and preview configured error pages', function (): void {
    $developer = developerToolsUser();

    expect(Gate::forUser($developer)->allows('viewLogViewer'))->toBeTrue();

    $this->actingAs($developer, 'web')
        ->get(route('central.dashboard.development.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('central/development/index')
            ->where('logViewerUrl', route('log-viewer.index')));

    $this->actingAs($developer, 'web')
        ->get(route('central.dashboard.development.errors.preview', 'tenant-configuring'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/tenant-configuring')
            ->where('preview', true));

    $superAdmin = developerToolsUser('SuperAdmin');

    expect(Gate::forUser($superAdmin)->allows('viewLogViewer'))->toBeTrue();

    $this->actingAs($superAdmin, 'web')
        ->get(route('central.dashboard.development.index'))
        ->assertOk();
});

it('redirects developers from the general central dashboard to the diagnostic hub', function (): void {
    $developer = developerToolsUser();

    $this->actingAs($developer, 'web')
        ->get(route('central.dashboard'))
        ->assertRedirect(route('central.dashboard.development.index'));
});

it('denies users without a developer or superadmin role access to diagnostic pages and logs', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user, 'web')
        ->get(route('central.dashboard.development.index'))
        ->assertForbidden();

    $this->actingAs($user, 'web')
        ->get(route('log-viewer.index'))
        ->assertForbidden();

    $this->actingAs($user, 'web')
        ->get('/log-viewer/api/files')
        ->assertForbidden();
});

it('keeps the log viewer unavailable outside central domains', function (): void {
    $developer = developerToolsUser();

    $this->actingAs($developer, 'web')
        ->get('http://tenant.example.test/log-viewer')
        ->assertNotFound();
});

it('prevents developers and superadmins from deleting or downloading log files', function (): void {
    $developer = developerToolsUser();
    $superAdmin = developerToolsUser('SuperAdmin');

    foreach ([$developer, $superAdmin] as $user) {
        expect(Gate::forUser($user)->allows('downloadLogFile'))->toBeFalse()
            ->and(Gate::forUser($user)->allows('downloadLogFolder'))->toBeFalse()
            ->and(Gate::forUser($user)->allows('deleteLogFile'))->toBeFalse()
            ->and(Gate::forUser($user)->allows('deleteLogFolder'))->toBeFalse();
    }
});
