<?php

use App\Models\Central\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function prepareSolicitacaoDocumentoTestTenant(TestCase $test): void
{
    $test->tenant = Tenant::create([
        'id' => (string) Str::uuid(),
        'status' => 'active',
    ]);

    File::put(database_path($test->tenant->database()->getName()), '');
    $domain = 'solicitacao-'.Str::uuid().'.test';
    $test->tenant->domains()->create(['domain' => $domain]);

    $test->tenant->run(function (): void {
        $installExitCode = Artisan::call('migrate:install', ['--database' => 'tenant']);
        expect($installExitCode)->toBe(0, Artisan::output());

        // These migrations use MySQL-only SQL and cannot run against the test SQLite database.
        DB::connection('tenant')->table('migrations')->insert([
            [
                'migration' => '2026_08_31_130320_update_status_column_on_solicitacoes_documentos_table',
                'batch' => 1,
            ],
            [
                'migration' => '2026_09_07_000002_fix_document_status_enum',
                'batch' => 1,
            ],
            [
                'migration' => '2026_09_18_121823_add_prova_integrity_constraints',
                'batch' => 1,
            ],
            [
                'migration' => '2026_09_18_121824_add_unique_constraint_to_justificativas_nao_submissao_table',
                'batch' => 1,
            ],
            [
                'migration' => '2026_09_11_154026_add_instituicao_id_to_prazos_provas_table',
                'batch' => 1,
            ],
            [
                'migration' => '2026_10_09_124518_add_curso_id_to_planificacoes',
                'batch' => 1,
            ],
        ]);
    });

    $migrateExitCode = Artisan::call('tenants:migrate', [
        '--tenants' => [$test->tenant->id],
        '--force' => true,
        '--no-interaction' => true,
    ]);
    expect($migrateExitCode)->toBe(0, Artisan::output());

    tenancy()->initialize($test->tenant);
    $test->withServerVariables(['HTTP_HOST' => $domain, 'SERVER_NAME' => $domain]);
    Auth::shouldUse('tenant');

    Role::findOrCreate('Aluno', 'tenant');
    Role::findOrCreate('Director', 'tenant');
    Role::findOrCreate('Secretaria', 'tenant');
}

function cleanupSolicitacaoDocumentoTestTenant(TestCase $test): void
{
    tenancy()->end();
    Auth::shouldUse(config('auth.defaults.guard'));
    DB::purge('tenant');

    if (isset($test->tenant)) {
        File::delete(database_path($test->tenant->database()->getName()));
    }
}
