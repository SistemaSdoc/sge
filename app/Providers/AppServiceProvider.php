<?php

namespace App\Providers;

use App\Models\Central\AnoLectivo;
use App\Models\Central\User as CentralUser;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\Aula;
use App\Models\Tenant\CalendarioProva;
use App\Models\Tenant\CursoTuteladoProfessor;
use App\Models\Tenant\Documento;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\ItemPagavel;
use App\Models\Tenant\Pagamento;
use App\Models\Tenant\Planificacao;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\User;
use App\Notifications\Channels\InstitutionLogoMailChannel;
use App\Observers\CursoTuteladoProfessorObserver;
use App\Observers\PagamentoObserver;
use App\Observers\UserEmailAlteradoObserver;
use App\Policies\Tenant\AcessManagementPolicy;
use App\Policies\Tenant\AnoLectivoPolicy;
use App\Policies\Tenant\AulaPolicy;
use App\Policies\Tenant\CalendarioProvaPolicy;
use App\Policies\Tenant\ColegioPolicy;
use App\Policies\Tenant\ConfirmacaoMatriculaPolicy;
use App\Policies\Tenant\ConselhoNotaPolicy;
use App\Policies\Tenant\DocumentoPolicy;
use App\Policies\Tenant\GrelhaCurricularPolicy;
use App\Policies\Tenant\GrupoPapPolicy;
use App\Policies\Tenant\HistoricoImportacaoPolicy;
use App\Policies\Tenant\HorarioPolicy;
use App\Policies\Tenant\ItemPagavelPolicy;
use App\Policies\Tenant\PautaPolicy;
use App\Policies\Tenant\PlanificacaoPolicy;
use App\Policies\Tenant\PrazoProvaPolicy;
use App\Policies\Tenant\RolePolicy;
use App\Policies\Tenant\SubmissaoProvaPolicy;
use App\Policies\Tenant\UserPolicy;
use App\Services\Tenant\TenantUrlGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->make(ChannelManager::class)->extend(
            'mail',
            fn ($app) => $app->make(InstitutionLogoMailChannel::class)
        );

        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            if (app()->environment(['local', 'testing'])) {
                return null;
            }

            if (! in_array($response->statusCode(), [403, 404, 410, 500, 503], true)) {
                return null;
            }

            if ($response->response->headers->has('X-Inertia')) {
                return null;
            }

            if ($response->statusCode() === 410) {
                return $response->render('errors/410')->withSharedData();
            }

            return $response->render('errors/error-page', [
                'status' => $response->statusCode(),
            ])->withSharedData();
        });

        Gate::define(
            'viewLogViewer',
            fn (mixed $user): bool => $user instanceof CentralUser
                && $user->hasAnyRole(['SuperAdmin', 'Developer']),
        );

        Gate::define('pauta.view', [PautaPolicy::class, 'view']);
        Gate::define('pauta.viewAny', [PautaPolicy::class, 'viewAny']);
        Gate::define('pauta.viewAnyCurso', [PautaPolicy::class, 'viewAnyCurso']);

        Gate::define('horarios.viewAny', [HorarioPolicy::class, 'viewAny']);
        Gate::define('colegios.viewAny', [ColegioPolicy::class, 'viewAny']);
        Gate::define('acessos.create', [AcessManagementPolicy::class, 'create']);
        Gate::define('acessos.viewAny', [AcessManagementPolicy::class, 'viewAny']);
        Gate::define('grelha-curricular.viewAny', [GrelhaCurricularPolicy::class, 'viewAny']);

        Gate::define('confirmacoes.matricula.viewAny', [ConfirmacaoMatriculaPolicy::class, 'viewAny']);
        Gate::define('confirmacoes.matricula.confirmar', [ConfirmacaoMatriculaPolicy::class, 'confirmar']);

        Gate::define('conselhoNotas.viewAny', [ConselhoNotaPolicy::class, 'viewAny']);
        Gate::define('conselhoNotas.view', [ConselhoNotaPolicy::class, 'view']);
        Gate::define('conselhoNotas.approve', [ConselhoNotaPolicy::class, 'approve']);
        Gate::define('conselhoNotas.reverse', [ConselhoNotaPolicy::class, 'reverse']);

        Gate::define('prazo-prova.viewAny', [PrazoProvaPolicy::class, 'viewAny']);
        Gate::define('prazo-prova.view', [PrazoProvaPolicy::class, 'view']);
        Gate::define('prazo-prova.create', [PrazoProvaPolicy::class, 'create']);
        Gate::define('prazo-prova.update', [PrazoProvaPolicy::class, 'update']);
        Gate::define('prazo-prova.delete', [PrazoProvaPolicy::class, 'delete']);
        Gate::define('prazo-prova.prorrogar', [PrazoProvaPolicy::class, 'prorrogar']);
        Gate::define('prazo-prova.fechar', [PrazoProvaPolicy::class, 'fechar']);

        Gate::define('submissao-prova.viewAny', [SubmissaoProvaPolicy::class, 'viewAny']);
        Gate::define('submissao-prova.view', [SubmissaoProvaPolicy::class, 'view']);
        Gate::define('submissao-prova.create', [SubmissaoProvaPolicy::class, 'create']);
        Gate::define('submissao-prova.update', [SubmissaoProvaPolicy::class, 'update']);
        Gate::define('submissao-prova.delete', [SubmissaoProvaPolicy::class, 'delete']);
        Gate::define('submissao-prova.avaliar', [SubmissaoProvaPolicy::class, 'avaliar']);
        Gate::define('submissao-prova.visualizarArquivo', [SubmissaoProvaPolicy::class, 'visualizarArquivo']);

        Gate::define('aula.viewAny', [AulaPolicy::class, 'viewAny']);
        Gate::define('aula.view', [AulaPolicy::class, 'view']);
        Gate::define('aula.create', [AulaPolicy::class, 'create']);
        Gate::define('aula.update', [AulaPolicy::class, 'update']);
        Gate::define('aula.delete', [AulaPolicy::class, 'delete']);
        Gate::define('aula.publicar', [AulaPolicy::class, 'publicar']);
        Gate::define('aula.cancelar', [AulaPolicy::class, 'cancelar']);

        Gate::policy(Aula::class, AulaPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(GrupoPap::class, GrupoPapPolicy::class);
        Gate::policy(Documento::class, DocumentoPolicy::class);
        Gate::policy(AnoLectivo::class, AnoLectivoPolicy::class);
        Gate::policy(ItemPagavel::class, ItemPagavelPolicy::class);
        Gate::policy(Planificacao::class, PlanificacaoPolicy::class);
        Gate::policy(TurmaAluno::class, ConfirmacaoMatriculaPolicy::class);
        Gate::policy(CalendarioProva::class, CalendarioProvaPolicy::class);

        Gate::define('colegios.viewAny', [ColegioPolicy::class, 'viewAny']);

        Gate::define(
            'manageHistorico',
            [HistoricoImportacaoPolicy::class, 'manage']
        );
        Gate::before(function ($user, $ability, array $arguments) {
            if (in_array($ability, [
                'conselhoNotas.viewAny',
                'conselhoNotas.view',
                'conselhoNotas.approve',
                'conselhoNotas.reverse',
            ], true)) {
                return $user->hasRole('SuperAdmin') ? false : null;
            }

            if (in_array($ability, [
                'downloadLogFile',
                'downloadLogFolder',
                'deleteLogFile',
                'deleteLogFolder',
            ], true)) {
                return false;
            }

            if ($ability === 'delete' && ($arguments[0] ?? null) instanceof Aluno) {
                return null;
            }

            return $user->hasRole('SuperAdmin') ? true : null;
        });

        ResetPassword::createUrlUsing(function ($user, string $token) {
            return app(TenantUrlGenerator::class)->route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        CursoTuteladoProfessor::observe(CursoTuteladoProfessorObserver::class);
        Pagamento::observe(PagamentoObserver::class);
        User::observe(UserEmailAlteradoObserver::class);
        CentralUser::observe(UserEmailAlteradoObserver::class);

        // Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
        //     if (\in_array($response->statusCode(), [403, 404, 500, 503])) {
        //         return $response->render('ErrorPage', [
        //             'status' => $response->statusCode(),
        //         ])->withSharedData();
        //     }
        // });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
                ? Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : null,
        );
    }
}
