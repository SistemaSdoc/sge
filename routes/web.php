<?php

use App\Actions\Central\Tenant\ExportTenantUsersMetrics;
use App\Http\Controllers\Central\AnoLectivoController;
use App\Http\Controllers\Central\AuditoriaController;
use App\Http\Controllers\Central\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Central\Auth\GoogleAuthController;
use App\Http\Controllers\Central\Auth\RegisteredController;
use App\Http\Controllers\Central\CalendarioAnualController;
use App\Http\Controllers\Central\CursoController;
use App\Http\Controllers\Central\DashboardController;
use App\Http\Controllers\Central\DeveloperToolsController;
use App\Http\Controllers\Central\DisciplinaController;
use App\Http\Controllers\Central\TenantController;
use App\Http\Controllers\Central\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Central Routes
|--------------------------------------------------------------------------
|
| Aqui você pode registrar as rotas centrais para a aplicação.
|
*/

foreach (config('tenancy.central_domains') as $domain) {
    Route::domain($domain)->group(function () {
        /*
        |--------------------------------------------------------------------------
        | Welcome Page
        |--------------------------------------------------------------------------
        */
        Route::inertia('/', 'central/welcome/index')->name('home');
        /*
        |--------------------------------------------------------------------------
        | Rotas de Autenticação Central
        |--------------------------------------------------------------------------
        */
        Route::get('register', [RegisteredController::class, 'create'])
            ->middleware('guest:web')
            ->name('central.register');

        Route::post('register', [RegisteredController::class, 'store'])
            ->middleware('guest:web')
            ->name('central.register.store');

        Route::get('login', [AuthenticatedSessionController::class, 'create'])
            ->middleware('guest:web')
            ->name('central.login');

        Route::post('login', [AuthenticatedSessionController::class, 'store'])
            ->middleware('guest:web')
            ->middleware('throttle:login')
            ->name('central.login.store');

        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
            ->middleware('auth:web')
            ->name('central.logout');

        // Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        //     ->middleware('guest')
        //     ->name('central.google.redirect');

        // Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
        //     ->name('central.google.callback');

        /*
        |--------------------------------------------------------------------------
        | Rotas Internas do central (Dashboard Routes)
        |--------------------------------------------------------------------------
        */
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('auth:web')
            ->name('central.dashboard');

        Route::middleware([
            'auth:web',
            'verified',
            'role:SuperAdmin',
        ])
            ->prefix('dashboard')
            ->name('central.dashboard.')
            ->group(function () {

                require base_path('routes/central-settings.php');

                Route::get('auditoria', [AuditoriaController::class, 'index'])
                    ->name('auditoria.index');

                /*
                |--------------------------------------------------------------------------
                | Tenants
                |--------------------------------------------------------------------------
                */

                Route::resource('tenants', TenantController::class);

                Route::post('tenants/{tenant}/impersonate', [TenantController::class, 'impersonate'])
                    ->name('tenants.impersonate');

                Route::post('tenants/{tenant}/toggle-status', [TenantController::class, 'toggleStatus'])
                    ->name('tenants.toggle-status');

                Route::post('tenants/{tenant}/recreate-database', [TenantController::class, 'recreateDatabase'])
                    ->name('tenants.recreate-database');

                Route::get('tenants/{tenant}/tables/size', [TenantController::class, 'showTablesSize'])
                    ->name('tenants.tables.size');

                Route::get('tenants/{tenant}/tables/records', [TenantController::class, 'showTablesRecords'])
                    ->name('tenants.tables.records');

                Route::get('tenants/{tenant}/users/metrics/export', ExportTenantUsersMetrics::class)
                    ->name('tenants.users.metrics.export');

                /*
                |--------------------------------------------------------------------------
                | Cursos
                |--------------------------------------------------------------------------
                */

                Route::resource('cursos', CursoController::class)->withTrashed(['show']);

                Route::post('cursos/{curso}/restore', [CursoController::class, 'restore'])
                    ->withTrashed()
                    ->name('cursos.restore');

                /*
                |--------------------------------------------------------------------------
                | Anos Lectivos
                |--------------------------------------------------------------------------
                */

                Route::resource('anos-lectivos', AnoLectivoController::class)
                    ->parameters(['anos-lectivos' => 'anoLectivo'])
                    ->only(['index', 'create', 'store']);

                Route::post('anos-lectivos/{anoLectivo}/arquivar', [AnoLectivoController::class, 'archive'])
                    ->name('anos-lectivos.archive');

                Route::post('anos-lectivos/{anoLectivo}/restaurar', [AnoLectivoController::class, 'restore'])
                    ->withTrashed()
                    ->name('anos-lectivos.restore');

                /*
                |--------------------------------------------------------------------------
                | Disciplinas
                |--------------------------------------------------------------------------
                */

                Route::resource('disciplinas', DisciplinaController::class)->withTrashed(['show']);

                Route::post('disciplinas/{disciplina}/restore', [DisciplinaController::class, 'restore'])
                    ->withTrashed()
                    ->name('disciplinas.restore');

                /*
                |--------------------------------------------------------------------------
                | Users
                |--------------------------------------------------------------------------
                */

                Route::resource('users', UserController::class);

                /*
                |--------------------------------------------------------------------------
                | Calendários
                |--------------------------------------------------------------------------
                */

                Route::resource('calendarios-anuais', CalendarioAnualController::class)
                    ->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['calendarios-anuais' => 'calendarioAnual']);

                Route::get('calendarios-anuais/{calendarioAnual}/download', [CalendarioAnualController::class, 'download'])
                    ->name('calendarios-anuais.download');

                Route::get('calendarios-anuais/{calendarioAnual}/view', [CalendarioAnualController::class, 'view'])
                    ->name('calendarios-anuais.view');

                Route::get('calendario-anual', [CalendarioAnualController::class, 'index'])
                    ->name('calendario-anual');
            });

        Route::middleware([
            'auth:web',
            'verified',
            'role:SuperAdmin|Developer',
        ])
            ->prefix('dashboard')
            ->name('central.dashboard.')
            ->group(function () {
                Route::get('desenvolvimento', [DeveloperToolsController::class, 'index'])
                    ->name('development.index');

                Route::get('desenvolvimento/erros/{page}', [DeveloperToolsController::class, 'preview'])
                    ->where('page', '[A-Za-z0-9-]+')
                    ->name('development.errors.preview');
            });
    });
}
