<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

test('shares an absolute avatar URL with Inertia', function (): void {
    Storage::fake('public');

    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('load')
        ->once()
        ->with('roles.permissions')
        ->andReturnSelf();
    $user->setAttribute('avatar', 'avatars/profile.jpg');

    $request = Request::create('/');
    $request->setUserResolver(fn (?string $guard = null): User => $user);

    $authUser = app(HandleInertiaRequests::class)->share($request)['auth']['user'];

    expect($authUser['avatar'])
        ->toBe($user->avatar_url)
        ->not->toBe('avatars/profile.jpg');
});
