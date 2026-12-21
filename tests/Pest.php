<?php

use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\AnoLectivo;
use App\Models\Tenant\Candidato;
use App\Models\Tenant\Classe;
use App\Models\Tenant\Curso;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Inscricao;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\NivelEnsino;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager;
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

function solicitacaoDocumentoTestDatabaseManager(Tenant $tenant): MySQLDatabaseManager
{
    $connectionName = 'tenant_test_manager';
    config([
        'database.connections.'.$connectionName => config('database.connections.mysql'),
    ]);
    DB::purge($connectionName);

    $databaseManager = $tenant->database()->manager();

    if (! $databaseManager instanceof MySQLDatabaseManager) {
        throw new RuntimeException('Os testes documentais precisam do gestor MySQL de tenants.');
    }

    // Keep CREATE/DROP DATABASE outside RefreshDatabase's central transaction.
    $databaseManager->setConnection($connectionName);

    return $databaseManager;
}

function createSolicitacaoDocumentoTestAnoLectivo(array $attributes = []): AnoLectivo
{
    $connection = DB::connection(config('tenancy.database.central_connection'));
    $year = (int) now()->format('Y');

    while ($connection->table('ano_lectivos')->where('ano_inicio', $year)->exists()) {
        $year++;
    }

    $start = now()->setDate($year, 1, 1)->startOfDay();
    $anoLectivo = new AnoLectivo;
    $anoLectivo->forceFill(array_replace([
        'ano_inicio' => $year,
        'nome' => "{$year}/".($year + 1),
        'data_inicio' => $start,
        'data_fim' => $start->copy()->addYear(),
        'activo' => true,
        'estado' => 'em_curso',
    ], $attributes))->save();

    return $anoLectivo;
}

function createCompleteSolicitacaoDocumentoTestAluno(User $user, array $attributes = []): Aluno
{
    $instituicao = $user->instituicao_id
        ? Instituicao::findOrFail($user->instituicao_id)
        : Instituicao::create([
            'nome' => 'Instituição de teste '.Str::uuid(),
            'sigla' => 'IT-'.Str::random(8),
            'tipo' => 'instituto',
            'status' => 1,
        ]);
    $curso = Curso::create([
        'nome' => 'Curso de teste '.Str::uuid(),
        'duracao_anos' => 1,
        'descricao' => 'Curso criado para a fixture de solicitação documental.',
        'status' => 1,
    ]);
    $instituicaoCurso = InstituicaoCurso::create([
        'curso_id' => $curso->id,
        'instituicao_id' => $instituicao->id,
        'duracao_anos' => 1,
    ]);
    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicao->id,
        'tipo_tutela' => 'propria',
    ]);
    $nivelEnsino = NivelEnsino::create([
        'nome' => 'Nível de teste '.Str::uuid(),
        'ordem' => 1,
        'activo' => true,
    ]);
    $classe = Classe::create([
        'nome' => 'Classe de teste '.Str::uuid(),
        'nivel_ensino' => $nivelEnsino->nome,
        'ordem' => 1,
    ]);
    $cursoClasse = CursoClasse::create([
        'curso_tutelado_id' => $cursoTutelado->id,
        'classe_id' => $classe->id,
        'nivel_ensino_id' => $nivelEnsino->id,
    ]);
    $turno = Turno::create(['nome' => 'Turno de teste '.Str::uuid()]);
    $cursoClasseTurno = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasse->id,
        'turno_id' => $turno->id,
    ]);
    $candidato = Candidato::create([
        'user_id' => $user->id,
        'nome' => $user->nome,
        'bi' => 'BI-'.Str::uuid(),
        'genero' => 'M',
        'nacionalidade' => 'Angolana',
        'naturalidade' => 'Luanda',
        'filiacao' => 'Filiação de teste',
        'data_nascimento' => '2000-01-01',
        'numero_estudante' => 'EST-'.Str::uuid(),
        'telefone' => $user->telefone ?? '900000000',
        'email' => $user->email,
        'municipio' => 'Luanda',
        'morada' => 'Morada de teste',
    ]);
    $inscricao = Inscricao::create([
        'curso_classe_turno_id' => $cursoClasseTurno->id,
        'candidato_id' => $candidato->id,
        'ano_lectivo_id' => createSolicitacaoDocumentoTestAnoLectivo()->id,
        'status' => 'aprovado',
    ]);

    return Aluno::create(array_replace([
        'user_id' => $user->id,
        'inscricao_id' => $inscricao->id,
        'instituicao_id' => $user->instituicao_id,
        'situacao' => 'activo',
    ], $attributes));
}

function prepareSolicitacaoDocumentoTestTenant(TestCase $test): void
{
    $test->tenant = Tenant::create([
        'id' => (string) Str::uuid(),
        'status' => 'active',
    ]);

    $databaseManager = solicitacaoDocumentoTestDatabaseManager($test->tenant);

    if (! $databaseManager->createDatabase($test->tenant)) {
        throw new RuntimeException('Não foi possível criar a base de dados do tenant de teste.');
    }

    $test->tenantDatabaseCreated = true;
    $domain = 'solicitacao-'.Str::uuid().'.test';
    $test->tenant->domains()->create(['domain' => $domain]);

    $migrateExitCode = Artisan::call('tenants:migrate', [
        '--tenants' => [$test->tenant->id],
        '--force' => true,
        '--no-interaction' => true,
    ]);
    expect($migrateExitCode)->toBe(0, Artisan::output());

    $seedExitCode = Artisan::call('tenants:seed', [
        '--tenants' => [$test->tenant->id],
        '--force' => true,
        '--no-interaction' => true,
    ]);
    expect($seedExitCode)->toBe(0, Artisan::output());

    tenancy()->initialize($test->tenant);
    $test->withServerVariables(['HTTP_HOST' => $domain, 'SERVER_NAME' => $domain]);
    URL::forceRootUrl('http://'.$domain);
    Auth::shouldUse('tenant');

    Role::findOrCreate('Aluno', 'tenant');
    Role::findOrCreate('Director', 'tenant');
    Role::findOrCreate('Secretaria', 'tenant');
}

function cleanupSolicitacaoDocumentoTestTenant(TestCase $test): void
{
    URL::forceRootUrl(null);
    tenancy()->end();
    Auth::shouldUse(config('auth.defaults.guard'));
    DB::purge('tenant');

    if (isset($test->tenant)) {
        if ($test->tenantDatabaseCreated ?? false) {
            $databaseManager = solicitacaoDocumentoTestDatabaseManager($test->tenant);
            $databaseName = $test->tenant->database()->getName();

            if ($databaseManager->databaseExists($databaseName) && ! $databaseManager->deleteDatabase($test->tenant)) {
                throw new RuntimeException('Não foi possível remover a base de dados do tenant de teste.');
            }
        }

        DB::purge('tenant_test_manager');
        Tenant::withoutEvents(fn () => $test->tenant->delete());
    }
}
