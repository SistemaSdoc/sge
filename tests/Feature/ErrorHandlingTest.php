<?php

use Illuminate\Support\Facades\Route;

test('production 404 responses use the custom Inertia error page', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $response = $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'text/html, application/xhtml+xml',
    ])->get('/missing-page-for-error-test');

    $response->assertNotFound();
    $response->assertJsonPath('component', 'errors/error-page');
    $response->assertJsonPath('props.status', 404);
});

test('production 410 responses use the custom gone page', function () {
    app()->detectEnvironment(fn (): string => 'production');

    Route::get('/gone-page-for-error-test', fn () => abort(410));

    $response = $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'text/html, application/xhtml+xml',
    ])->get('/gone-page-for-error-test');

    $response->assertStatus(410);
    $response->assertJsonPath('component', 'errors/410');
});
