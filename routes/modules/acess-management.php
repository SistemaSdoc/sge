<?php

use App\Http\Controllers\Tenant\AccessManagementController;
use App\Http\Controllers\Tenant\AuditoriaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['permission:acessos.viewAny'])->group(function () {
    Route::get('/access-management', [AccessManagementController::class, 'index'])
        ->name('access-management.index');

    Route::post('/access-management/{user}', [AccessManagementController::class, 'store'])
        ->name('access-management.store');
});

Route::get('/auditoria', [AuditoriaController::class, 'index'])
    ->middleware('role:Director')
    ->name('auditoria.index');
