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
use App\Http\Controllers\Central\EstatisticasController;
use App\Http\Controllers\Central\MinisterioUserController;
use App\Http\Controllers\Central\RelatorioNacionalController;
use App\Http\Controllers\Central\TenantController;
use App\Http\Controllers\Central\TipoDocumentoController;
use App\Http\Controllers\Central\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Central Routes
|--------------------------------------------------------------------------
*/

foreach (config('tenancy.central_domains') as $domain) {
    Route::domain($domain)->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Públicas
        |--------------------------------------------------------------------------
        */
        Route::inertia('/', 'central/welcome/index')->name('home');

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
        | Autenticadas (todos os utilizadores centrais)
        |--------------------------------------------------------------------------
        | O middleware "ministerio" vem primeiro: se o utilizador for do
        | ministério, é redirecionado para /ministerio antes de qualquer
        | outra verificação.
        */
        Route::middleware(['auth:web', 'ministerio'])->group(function () {

            Route::get('/ministerio', [RelatorioNacionalController::class, 'index'])
                ->name('central.ministerio');

            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('central.dashboard');

            Route::get('/estatisticas', [EstatisticasController::class, 'index'])
                ->name('estatisticas');
        });

        /*
        |--------------------------------------------------------------------------
        | Dashboard (apenas SuperAdmin)
        |--------------------------------------------------------------------------
        | Ordem dos middlewares: auth → ministerio → verified → role.
        | "ministerio" tem de vir antes de "role", senão o utilizador do
        | ministério recebe 403 em vez de ser redirecionado.
        */
        Route::middleware([
            'auth:web',
            'ministerio',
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
                | Utilizadores do ministério
                */
                Route::get('ministerio-users/create', [MinisterioUserController::class, 'create'])
                    ->name('ministerio-users.create');

                Route::post('ministerio-users', [MinisterioUserController::class, 'store'])
                    ->name('ministerio-users.store');

                /*
                | Tenants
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
                | Cursos
                */
                Route::resource('cursos', CursoController::class)->withTrashed(['show']);

                Route::post('cursos/{curso}/restore', [CursoController::class, 'restore'])
                    ->withTrashed()
                    ->name('cursos.restore');

                /*
                | Anos lectivos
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
                | Disciplinas
                */
                Route::resource('disciplinas', DisciplinaController::class)->withTrashed(['show']);

                Route::post('disciplinas/{disciplina}/restore', [DisciplinaController::class, 'restore'])
                    ->withTrashed()
                    ->name('disciplinas.restore');

                Route::resource('tipos-documentos', TipoDocumentoController::class)
                    ->parameters(['tipos-documentos' => 'tipoDocumento'])
                    ->only(['index', 'create', 'store', 'edit', 'update']);

                /*
                | Utilizadores
                */
                Route::resource('users', UserController::class);

                /*
                | Calendários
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
