<?php

declare(strict_types=1);

use App\Actions\Tenant\GrupoPap\ExportarListaGruposPap;
use App\Actions\Tenant\Turma\ExportarListaGruposPap as ExportarListaGruposPapTurma;
use App\Http\Controllers\Tenant\AlunoController;
use App\Http\Controllers\Tenant\AnoLectivoController;
use App\Http\Controllers\Tenant\AulaController;
use App\Http\Controllers\Tenant\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Tenant\Auth\NewPasswordController;
use App\Http\Controllers\Tenant\Auth\PasswordResetLinkController;
use App\Http\Controllers\Tenant\AvaliacaoProvaController;
use App\Http\Controllers\Tenant\AvisoController;
use App\Http\Controllers\Tenant\CalendarioAnualController;
use App\Http\Controllers\Tenant\CalendarioProvaController;
use App\Http\Controllers\Tenant\CertificadoController;
use App\Http\Controllers\Tenant\ClasseController as ClasseControllerGeral;
use App\Http\Controllers\Tenant\ClasseTurnoDisciplinaController;
use App\Http\Controllers\Tenant\ClasseTurnoDisciplinaHorarioController;
use App\Http\Controllers\Tenant\ClasseTurnoTurmaController;
use App\Http\Controllers\Tenant\Colegios\ExportarListaAlunosTurmaController;
use App\Http\Controllers\Tenant\CompletarPerfilController;
use App\Http\Controllers\Tenant\ConselhoNotaController;
use App\Http\Controllers\Tenant\CursoClasseController;
use App\Http\Controllers\Tenant\CursoClasseTurnoController;
use App\Http\Controllers\Tenant\CursoTuteladoController;
use App\Http\Controllers\Tenant\CursoTuteladoProfessorController;
use App\Http\Controllers\Tenant\CursoTuteladoSecretarioController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\DesempenhoAlunoController;
use App\Http\Controllers\Tenant\DesempenhoProfessorController;
use App\Http\Controllers\Tenant\DocumentosController;
use App\Http\Controllers\Tenant\FichaMatriculaController;
use App\Http\Controllers\Tenant\FolhaAprovacaoController;
use App\Http\Controllers\Tenant\GrelhaCurricularController;
use App\Http\Controllers\Tenant\Historico\HistoricoManualController;
use App\Http\Controllers\Tenant\HistoricoNotaController;
use App\Http\Controllers\Tenant\HorarioController;
use App\Http\Controllers\Tenant\ImportarHistoricoController;
use App\Http\Controllers\Tenant\InscricaoController;
use App\Http\Controllers\Tenant\InstituicaoController;
use App\Http\Controllers\Tenant\InstituicaoCurso\TurmaDisciplinaProfessorController;
use App\Http\Controllers\Tenant\ItemPagavelController;
use App\Http\Controllers\Tenant\NotaAlunoController;
use App\Http\Controllers\Tenant\NotaDisciplinaController;
use App\Http\Controllers\Tenant\NotaDisciplinaRecursoController;
use App\Http\Controllers\Tenant\NotificacaoController;
use App\Http\Controllers\Tenant\PagamentoController;
use App\Http\Controllers\Tenant\Pap\Aprovacao\Coordenacao\AprovarTemaPapController as AprovarTemaPapCoordenacaoController;
use App\Http\Controllers\Tenant\Pap\Aprovacao\Coordenacao\ReenviarTemaPapController as ReenviarTemaPapCoordenacaoController;
use App\Http\Controllers\Tenant\Pap\Aprovacao\Coordenacao\ReprovarTemaPapController as ReprovarTemaPapCoordenacaoController;
use App\Http\Controllers\Tenant\Pap\Aprovacao\Coordenacao\SolicitarMelhoriaTemaPapController as SolicitarMelhoriaTemaPapCoordenacaoController;
use App\Http\Controllers\Tenant\Pap\Aprovacao\Tutor\AprovarTemaPapController as AprovarTemaPapTutorController;
use App\Http\Controllers\Tenant\Pap\Aprovacao\Tutor\SolicitarMelhoriaTemaPapController as SolicitarMelhoriaTemaPapTutorController;
use App\Http\Controllers\Tenant\Pap\BancaJuriPapController;
use App\Http\Controllers\Tenant\Pap\DefesaPapController;
use App\Http\Controllers\Tenant\Pap\ElementoGrupoPapController;
use App\Http\Controllers\Tenant\Pap\GrupoPapController;
use App\Http\Controllers\Tenant\Pap\ListarTemasPapController;
use App\Http\Controllers\Tenant\Pap\ListarTrabalhosPapController;
use App\Http\Controllers\Tenant\Pap\TemaPapController;
use App\Http\Controllers\Tenant\Pap\Trabalho\Coordenacao\AprovarTrabalhoPapController as AprovarTrabalhoPapCoordenacaoController;
use App\Http\Controllers\Tenant\Pap\Trabalho\Coordenacao\SolicitarCorrecaoTrabalhoPapController as SolicitarCorrecaoTrabalhoPapCoordenacaoController;
use App\Http\Controllers\Tenant\Pap\Trabalho\SubmeterTrabalhoPapController;
use App\Http\Controllers\Tenant\Pap\Trabalho\TrabalhoPapController as TrabalhoPapLeituraController;
use App\Http\Controllers\Tenant\Pap\Trabalho\Tutor\AprovarTrabalhoPapController as AprovarTrabalhoPapTutorController;
use App\Http\Controllers\Tenant\Pap\Trabalho\Tutor\SolicitarCorrecaoTrabalhoPapController as SolicitarCorrecaoTrabalhoPapTutorController;
use App\Http\Controllers\Tenant\PautaController;
use App\Http\Controllers\Tenant\PeriodoLancamentoNotasController;
use App\Http\Controllers\Tenant\PlanificacaoController;
use App\Http\Controllers\Tenant\PrazoProvaController;
use App\Http\Controllers\Tenant\PreencherHistoricoController;
use App\Http\Controllers\Tenant\ProfessorController as ProfessorControllerGeral;
use App\Http\Controllers\Tenant\ProfessorJustificativaController;
use App\Http\Controllers\Tenant\ReciboController;
use App\Http\Controllers\Tenant\RegraAvaliacaoController;
use App\Http\Controllers\Tenant\RelatorioController;
use App\Http\Controllers\Tenant\RelatorioPropinaController;
use App\Http\Controllers\Tenant\RoleController;
use App\Http\Controllers\Tenant\SolicitacaoEdicaoPautaController;
use App\Http\Controllers\Tenant\SubmissaoProvaController;
use App\Http\Controllers\Tenant\TurmaController;
use App\Http\Controllers\Tenant\TurnoController;
use App\Http\Controllers\Tenant\UserController;
use App\Http\Controllers\Tenant\UserPermissionController;
use App\Http\Controllers\Tenant\UserProfileController;
use App\Http\Middleware\CheckTenantStatus;
use App\Http\Middleware\Tenant\EnsureEnrollmentNotCancelled;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Aqui você pode registrar as rotas de tenant para a aplicação.
|
*/

Route::middleware([
    'web',
    PreventAccessFromCentralDomains::class,
    InitializeTenancyByDomain::class,
])->group(function () {
    Broadcast::routes(['middleware' => ['web', 'auth:tenant', EnsureEnrollmentNotCancelled::class]]);

    /*
    |--------------------------------------------------------------------------
    | Rotas de Autenticação de Tenant
    |--------------------------------------------------------------------------
    */

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->middleware('guest:tenant')
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('guest:tenant')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->middleware('guest:tenant')
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('guest:tenant')
        ->name('password.update');

    Route::get('/', [AuthenticatedSessionController::class, 'create'])
        ->middleware('guest:tenant')
        ->name('tenant.login');

    Route::post('/', [AuthenticatedSessionController::class, 'store'])
        ->middleware('guest:tenant')
        ->name('tenant.login.store');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('auth:tenant')
        ->name('tenant.logout');

    Route::get('token/{token}', [AuthenticatedSessionController::class, 'token'])
        ->middleware('guest:tenant')
        ->name('tenant.login.token');

    /*
    |--------------------------------------------------------------------------
    | Rota Pública para Consulta do Certificado via QRcode
    |--------------------------------------------------------------------------
    */

    Route::get('/certificados/{aluno}/verificar', [CertificadoController::class, 'show'])
        ->name('certificados.verificar');

    /*
    |--------------------------------------------------------------------------
    | Conclusão do Perfil do Aluno
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'auth:tenant',
        EnsureEnrollmentNotCancelled::class,
        'tenant.status',
        'role:Aluno',
    ])->group(function () {
        Route::get('student/profile/complete', [CompletarPerfilController::class, 'edit'])
            ->name('tenant.student-profile.edit');

        Route::put('student/profile/complete', [CompletarPerfilController::class, 'update'])
            ->name('tenant.student-profile.update');
    });

    /*
    |--------------------------------------------------------------------------
    | Rotas Internas do Tenant (Dashboard Routes)
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['auth:tenant', EnsureEnrollmentNotCancelled::class, 'tenant.status', 'perfil.completo'])
        ->name('tenant.dashboard');

    Route::middleware([
        'auth:tenant',
        EnsureEnrollmentNotCancelled::class,
        'verified',
        'role:SuperAdmin|Director|Subdirector|Secretaria|Secretario do Curso|Professor|Aluno',
        CheckTenantStatus::class,
        'perfil.completo',
    ])
        ->prefix('dashboard')
        ->name('tenant.dashboard.')
        ->group(function () {

            require base_path('routes/modules/confirmar-matriculas.php');
            require base_path('routes/modules/acess-management.php');
            require base_path('routes/modules/certificado.php');
            require base_path('routes/modules/pautas.php');
            // A consulta e a configuração dos quadros herdam a autenticação tenant acima.
            require base_path('routes/modules/quadro-honra.php');
            require base_path('routes/modules/notas.php');
            require base_path('routes/modules/pap-grupo-detalhes.php');
            require base_path('routes/settings.php');

            // ─────────────────────────────────────────────────────────────
            // Planificações
            // ─────────────────────────────────────────────────────────────
            Route::prefix('planificacoes')->name('planificacoes.')->group(function () {

                Route::get('/', [PlanificacaoController::class, 'index'])
                    ->name('index');

                Route::get('/create', [PlanificacaoController::class, 'create'])
                    ->name('create');

                Route::post('/', [PlanificacaoController::class, 'store'])
                    ->name('store');

                Route::get('/por-disciplina/{disciplina}', [PlanificacaoController::class, 'porDisciplina'])
                    ->name('por-disciplina');

                Route::get('/versao/{versao}/preview', [PlanificacaoController::class, 'preview'])
                    ->name('preview');

                Route::get('/versao/{versao}/download', [PlanificacaoController::class, 'download'])
                    ->name('download');

                Route::get('/{planificacao}', [PlanificacaoController::class, 'show'])
                    ->name('show');

                Route::delete('/{planificacao}', [PlanificacaoController::class, 'destroy'])
                    ->name('destroy');
            });

            // ─────────────────────────────────────────────────────────────
            // AULAS / SUMÁRIOS — rotas partilhadas (professor / aluno / direção)
            // O controller ramifica por perfil dentro do index()
            // ─────────────────────────────────────────────────────────────
            Route::get('aulas', [AulaController::class, 'index'])->name('aulas.index');
            Route::get('aulas/{aula}', [AulaController::class, 'show'])->name('aulas.show');

            Route::resource('users', UserController::class)->except(['show']);

            Route::get('users/{user}/permissions', [UserPermissionController::class, 'create'])
                ->name('users.permissions.create');

            Route::put('users/{user}/permissions', [UserPermissionController::class, 'update'])
                ->name('users.permissions.update');

            Route::get('users/{user}/academic', [UserProfileController::class, 'academic'])
                ->name('users.academic');

            Route::put('users/{user}/personal', [UserProfileController::class, 'updatePersonal'])
                ->name('users.personal.update');

            Route::post('users/{user}/avatar', [UserProfileController::class, 'updateAvatar'])
                ->name('users.avatar.update');

            Route::get('users/{user}/security', [UserProfileController::class, 'security'])
                ->name('users.security');

            Route::get('users/{user}', [UserProfileController::class, 'show'])
                ->name('users.show');

            Route::resource('roles', RoleController::class)->except(['show']);
            Route::resource('alunos', AlunoController::class)->except(['index', 'show']);
            Route::resource('avisos', AvisoController::class);
            Route::get('calendarios-anuais', [CalendarioAnualController::class, 'index'])
                ->name('calendarios-anuais.index');
            Route::get('calendarios-anuais/{calendarioAnual}/download', [CalendarioAnualController::class, 'download'])
                ->name('calendarios-anuais.download');
            Route::get('calendarios-anuais/{calendarioAnual}/view', [CalendarioAnualController::class, 'view'])
                ->name('calendarios-anuais.view');
            Route::resource('anos-lectivos', AnoLectivoController::class)
                ->only(['index'])
                ->parameters(['anos-lectivos' => 'anoLectivo']);
            Route::resource('regras-avaliacao', RegraAvaliacaoController::class)->parameters(['regras-avaliacao' => 'regraAvaliacao']);

            /*
            |--------------------------------------------------------------------------
            | Alunos - Ações Adicionais
            |--------------------------------------------------------------------------
            */

            Route::get('alunos/{aluno}/turmas-disponiveis', [AlunoController::class, 'turmasDisponiveis'])
                ->name('alunos.turmas-disponiveis');

            Route::get('alunos/{aluno}/ficha-matricula', [FichaMatriculaController::class, 'pdf'])
                ->name('alunos.ficha-matricula');

            /*
            |--------------------------------------------------------------------------
            | Pagamentos e Itens Pagáveis
            |--------------------------------------------------------------------------
            */

            Route::resource('pagamentos', PagamentoController::class)->parameters(['pagamentos' => 'pagamento']);
            Route::resource('itens-pagaveis', ItemPagavelController::class)->parameters(['itens-pagaveis' => 'itemPagavel']);

            /*
            |--------------------------------------------------------------------------
            | Turmas - Atribuição de Alunos
            |--------------------------------------------------------------------------
            */

            Route::get('turmas/{aluno}/turmas-disponiveis', [TurmaController::class, 'getTurmasDisponiveis'])
                ->name('turmas.turmas-disponiveis');

            Route::post('turmas/{aluno}/atribuir', [TurmaController::class, 'atribuirTurma'])
                ->name('turmas.atribuir');

            Route::get('turmas/get-turnos/{cursoClasse}', [TurmaController::class, 'getTurnos'])
                ->name('turmas.get-turnos');

            /*
            |--------------------------------------------------------------------------
            | Inscrições
            |--------------------------------------------------------------------------
            */

            Route::resource('inscricoes', InscricaoController::class)
                ->parameters(['inscricoes' => 'inscricao'])
                ->except(['index', 'show', 'create', 'store']);

            Route::patch('inscricoes/{inscricao}/reativar', [InscricaoController::class, 'reativar'])
                ->name('inscricoes.reativar');

            /*
            |--------------------------------------------------------------------------
            | Certificados
            |--------------------------------------------------------------------------
            */

            Route::get('certificados/{aluno}', [CertificadoController::class, 'show'])
                ->name('certificados.show');

            /*
            |--------------------------------------------------------------------------
            | Instituições e Prazos de Lançamento de Notas
            |--------------------------------------------------------------------------
            */

            Route::resource('instituicoes', InstituicaoController::class)->parameters(['instituicoes' => 'instituicao']);

            Route::get('instituicoes/{instituicao}/prazos-lancamento-notas', [PeriodoLancamentoNotasController::class, 'edit'])
                ->name('instituicoes.prazos-lancamento-notas.edit');

            Route::put('instituicoes/{instituicao}/prazos-lancamento-notas', [PeriodoLancamentoNotasController::class, 'update'])
                ->name('instituicoes.prazos-lancamento-notas.update');

            require base_path('routes/modules/colegios.php');

            /*
            |--------------------------------------------------------------------------
            | Calendário de Provas
            |--------------------------------------------------------------------------
            */
            Route::prefix('calendario-provas')->name('calendario-provas.')->group(function () {
                Route::get('/', [CalendarioProvaController::class, 'index'])->name('index');
                Route::get('/create', [CalendarioProvaController::class, 'create'])->name('create');
                Route::post('/', [CalendarioProvaController::class, 'store'])->name('store');
                Route::get('/{calendarioProva}', [CalendarioProvaController::class, 'show'])->name('show');
                Route::get('/{calendarioProva}/edit', [CalendarioProvaController::class, 'edit'])->name('edit');
                Route::put('/{calendarioProva}', [CalendarioProvaController::class, 'update'])->name('update');
                Route::patch('/{calendarioProva}/toggle-ativo', [CalendarioProvaController::class, 'toggleAtivo'])->name('toggle-ativo');
                Route::delete('/{calendarioProva}', [CalendarioProvaController::class, 'destroy'])->name('destroy');
            });

            /*
            |--------------------------------------------------------------------------
            | Cursos Tutelados
            |--------------------------------------------------------------------------
            */

            Route::resource('instituicoes.cursos-tutelados', CursoTuteladoController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                ])
                ->except(['index', 'show']);

            Route::get('instituicoes/{instituicao}/cursos-tutelados-cursos-disponiveis', [CursoTuteladoController::class, 'cursosDisponiveis'])
                ->name('instituicoes.cursos-tutelados.cursos-disponiveis');

            Route::get('{instituicao}/cursos-tutelados/curso-detalhes', [CursoTuteladoController::class, 'cursoDetalhes'])
                ->name('tenant.dashboard.instituicoes.cursos-tutelados.curso-detalhes');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/criterios-pap', [CursoTuteladoController::class, 'uploadCriteriosPap'])
                ->name('instituicoes.cursos-tutelados.criterios-pap');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/sugestoes-temas', [CursoTuteladoController::class, 'storeSugestaoTema'])
                ->name('instituicoes.cursos-tutelados.sugestoes-temas.store');

            Route::put('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/sugestoes-temas/{sugestao}', [CursoTuteladoController::class, 'updateSugestaoTema'])
                ->name('instituicoes.cursos-tutelados.sugestoes-temas.update');

            Route::delete('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/sugestoes-temas/{sugestao}', [CursoTuteladoController::class, 'destroySugestaoTema'])
                ->name('instituicoes.cursos-tutelados.sugestoes-temas.destroy');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/sugestoes-temas/{sugestao}/aprovar', [CursoTuteladoController::class, 'aprovarSugestaoTema'])
                ->name('instituicoes.cursos-tutelados.sugestoes-temas.aprovar');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/sugestoes-temas/{sugestao}/rejeitar', [CursoTuteladoController::class, 'rejeitarSugestaoTema'])
                ->name('instituicoes.cursos-tutelados.sugestoes-temas.rejeitar');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/sugestoes-temas/{sugestao}/solicitar-melhoria', [CursoTuteladoController::class, 'solicitarMelhoriaSugestaoTema'])
                ->name('instituicoes.cursos-tutelados.sugestoes-temas.solicitar-melhoria');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/sugestoes-temas/{sugestao}/resubmeter', [CursoTuteladoController::class, 'resubmeterSugestaoTema'])
                ->name('instituicoes.cursos-tutelados.sugestoes-temas.resubmeter');

            /*
            |--------------------------------------------------------------------------
            | Professores de Cursos Tutelados
            |--------------------------------------------------------------------------
            */

            Route::resource('professores', ProfessorControllerGeral::class)->parameters(['professores' => 'professor']);

            Route::resource('instituicoes.cursos-tutelados.professores', CursoTuteladoProfessorController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'professores' => 'professor',
                ]);

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/secretarios', [CursoTuteladoSecretarioController::class, 'store'])
                ->name('instituicoes.cursos-tutelados.secretarios.store');

            Route::delete('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/secretarios/{secretario}', [CursoTuteladoSecretarioController::class, 'destroy'])
                ->name('instituicoes.cursos-tutelados.secretarios.destroy');

            /*
            |--------------------------------------------------------------------------
            | Classes de Cursos Tutelados
            |--------------------------------------------------------------------------
            */

            Route::resource('classes', ClasseControllerGeral::class)->parameters(['classes' => 'classe']);

            /*
            |--------------------------------------------------------------------------
            | Turnos de Classes de Cursos Tutelados
            |--------------------------------------------------------------------------
            */

            Route::resource('turnos', TurnoController::class);

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes-turnos', [CursoClasseTurnoController::class, 'index'])
                ->name('curso-classe-turno.index');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/create', [CursoClasseTurnoController::class, 'create'])
                ->name('curso-classe-turno.create');

            Route::put('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos', [CursoClasseTurnoController::class, 'store'])
                ->name('curso-classe-turno.store');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/edit', [CursoClasseTurnoController::class, 'edit'])
                ->name('curso-classe-turno.edit');

            Route::patch('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos', [CursoClasseTurnoController::class, 'update'])
                ->name('curso-classe-turno.update');

            /*
            |--------------------------------------------------------------------------
            | Disciplinas de Turnos de Classes
            |--------------------------------------------------------------------------
            */

            Route::resource('instituicoes.cursos-tutelados.classes.turnos.disciplinas', ClasseTurnoDisciplinaController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'classes' => 'cursoClasse',
                    'turnos' => 'cursoClasseTurno',
                    'disciplinas' => 'classeTurnoDisciplina',
                ]);

            /*
            |--------------------------------------------------------------------------
            | Turmas de Turnos de Classes
            |--------------------------------------------------------------------------
            */

            Route::resource('instituicoes.cursos-tutelados.classes.turnos.turmas', ClasseTurnoTurmaController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'classes' => 'cursoClasse',
                    'turnos' => 'cursoClasseTurno',
                    'turmas' => 'turma',
                ])
                ->except(['show']);

            /*
            |--------------------------------------------------------------------------
            | Notas de Disciplinas
            |--------------------------------------------------------------------------
            */

            Route::resource('instituicoes.cursos-tutelados.classes.turnos.turmas.disciplinas', ClasseTurnoDisciplinaController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'classes' => 'cursoClasse',
                    'turnos' => 'cursoClasseTurno',
                    'turmas' => 'turma',
                    'disciplinas' => 'classeTurnoDisciplina',
                ])->only(['index', 'update', 'destroy']);

            // 2FA de notas desativado temporariamente; middleware preservado para reativação.
            // ->middleware('notes.two-factor:discipline')
            Route::resource('instituicoes.cursos-tutelados.classes.turnos.turmas.disciplinas.notas', NotaDisciplinaController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'classes' => 'cursoClasse',
                    'turnos' => 'cursoClasseTurno',
                    'turmas' => 'turma',
                    'disciplinas' => 'classeTurnoDisciplina',
                    'notas' => 'notaDisciplina',
                ])->only(['index', 'create', 'store']);

            /*
            |--------------------------------------------------------------------------
            | Notas de Recurso
            |--------------------------------------------------------------------------
            */

            // 2FA de notas desativado temporariamente; middleware preservado para reativação.
            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/disciplinas/{classeTurnoDisciplina}/notas/recurso', [NotaDisciplinaRecursoController::class, 'index'])
                // ->middleware('notes.two-factor:discipline')
                ->name('turma.disciplinas.notas.recurso.index');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/disciplinas/{classeTurnoDisciplina}/notas/recurso', [NotaDisciplinaRecursoController::class, 'store'])
                // ->middleware('notes.two-factor:discipline')
                ->name('turma.disciplinas.notas.recurso.store');

            /*
            |--------------------------------------------------------------------------
            | Professores de Disciplinas de Turmas
            |--------------------------------------------------------------------------
            */

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/disciplinas/{classeTurnoDisciplina}/professores/create', [TurmaDisciplinaProfessorController::class, 'create'])
                ->name('turma.disciplinas.professores.create');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/disciplinas/{classeTurnoDisciplina}/professores', [TurmaDisciplinaProfessorController::class, 'store'])
                ->name('turma.disciplinas.professores.store');

            Route::delete('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/disciplinas/{classeTurnoDisciplina}/professores', [TurmaDisciplinaProfessorController::class, 'destroy'])
                ->name('turma.disciplinas.professores.destroy');

            /*
            |--------------------------------------------------------------------------
            | Relatorio geral do tenant
            |--------------------------------------------------------------------------
            */
            Route::get('/relatorios', [RelatorioController::class, 'index'])
                ->name('relatorios.index');

            Route::get('/professor/desempenho', [DesempenhoProfessorController::class, 'index'])
                ->name('professor.desempenho');

            Route::get('/aluno/desempenho', [DesempenhoAlunoController::class, 'index'])
                ->name('aluno.desempenho');
            /*
            |--------------------------------------------------------------------------
            | Horários de Disciplinas de Turmas
            |--------------------------------------------------------------------------
            */

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/disciplinas/{classeTurnoDisciplina}/horarios', [ClasseTurnoDisciplinaHorarioController::class, 'create'])
                ->name('turma.disciplinas.horarios.create');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/disciplinas/{classeTurnoDisciplina}/horarios', [ClasseTurnoDisciplinaHorarioController::class, 'store'])
                ->name('turma.disciplinas.horarios.store');

            /*
            |--------------------------------------------------------------------------
            | Grupos PAP
            |--------------------------------------------------------------------------
            */

            Route::get('pap/temas', [ListarTemasPapController::class, 'index'])
                ->name('pap.temas');

            Route::get('pap/trabalhos', [ListarTrabalhosPapController::class, 'index'])
                ->name('pap.trabalhos');

            Route::get('pap/exportar-lista', ExportarListaGruposPap::class)
                ->name('grupos-pap.exportar-lista');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/exportar-lista', ExportarListaGruposPapTurma::class)
                ->name('turma.pap.exportar-lista');

            Route::get('pap', [GrupoPapController::class, 'index'])
                ->middleware('propina.em.dia')
                ->name('grupos-pap.index');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/alunos-disponiveis', [GrupoPapController::class, 'alunosDisponiveis'])
                ->name('turma.pap.alunos-disponiveis');

            Route::resource('instituicoes.cursos-tutelados.classes.turnos.turmas.pap', GrupoPapController::class)
                ->except(['show'])
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'classes' => 'cursoClasse',
                    'turnos' => 'cursoClasseTurno',
                    'turmas' => 'turma',
                    'pap' => 'grupoPap',
                ]);

            Route::put('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/data-defesa', [DefesaPapController::class, 'definirData'])
                ->name('turma.pap.definir-data');

            Route::prefix('instituicoes/{instituicao}/pap')->group(function () {
                Route::get('create', [GrupoPapController::class, 'createIndependente'])
                    ->name('grupos-pap.create');

                Route::post('/', [GrupoPapController::class, 'storeIndependente'])
                    ->name('grupos-pap.store');

                Route::get('classes', [GrupoPapController::class, 'classes'])
                    ->name('grupos-pap.classes');

                Route::get('turnos', [GrupoPapController::class, 'turnos'])
                    ->name('grupos-pap.turnos');

                Route::get('turmas', [GrupoPapController::class, 'turmas'])
                    ->name('grupos-pap.turmas');

                Route::get('form-options', [GrupoPapController::class, 'formOptions'])
                    ->name('grupos-pap.form-options');
            });

            /*
            |--------------------------------------------------------------------------
            | Temas do PAP
            |--------------------------------------------------------------------------
            */

            Route::resource('instituicoes.cursos-tutelados.classes.turnos.turmas.pap.tema', TemaPapController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'classes' => 'cursoClasse',
                    'turnos' => 'cursoClasseTurno',
                    'turmas' => 'turma',
                    'pap' => 'grupoPap',
                ])->only(['create', 'store']);

            /*
            |--------------------------------------------------------------------------
            | Elementos do PAP (Alunos)
            |--------------------------------------------------------------------------
            */

            Route::resource('instituicoes.cursos-tutelados.classes.turnos.turmas.pap.elementos', ElementoGrupoPapController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'classes' => 'cursoClasse',
                    'turnos' => 'cursoClasseTurno',
                    'turmas' => 'turma',
                    'pap' => 'grupoPap',
                    'elementos' => 'elementoGrupoPap',
                ])->only(['create', 'store', 'destroy']);

            Route::put('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/elementos/{elementoGrupoPap}/nota', [ElementoGrupoPapController::class, 'actualizarNota'])
                ->name('turma.pap.elementos.atualizar-nota');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/alunos-disponiveis', [ElementoGrupoPapController::class, 'alunosDisponiveis'])
                ->name('turma.pap.elementos.alunos-disponiveis');

            /*
            |--------------------------------------------------------------------------
            | Trabalho PAP (Submissão e Aprovação)
            |--------------------------------------------------------------------------
            */

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/trabalho/submeter', [SubmeterTrabalhoPapController::class, 'store'])
                ->name('pap.trabalho.submeter');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/trabalho/tutor/aprovar', [AprovarTrabalhoPapTutorController::class, 'store'])
                ->name('pap.trabalho.tutor.aprovar');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/trabalho/tutor/correcao', [SolicitarCorrecaoTrabalhoPapTutorController::class, 'store'])
                ->name('pap.trabalho.tutor.correcao');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/trabalho/coordenacao/aprovar', [AprovarTrabalhoPapCoordenacaoController::class, 'store'])
                ->name('pap.trabalho.coordenacao.aprovar');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/trabalho/coordenacao/correcao', [SolicitarCorrecaoTrabalhoPapCoordenacaoController::class, 'store'])
                ->name('pap.trabalho.coordenacao.correcao');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/trabalho/versao/{numeroVersao}/download', [TrabalhoPapLeituraController::class, 'download'])
                ->name('pap.trabalho.versao.download')
                ->whereNumber('numeroVersao');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/trabalho/versao/{numeroVersao}/visualizar', [TrabalhoPapLeituraController::class, 'visualizar'])
                ->name('pap.trabalho.versao.visualizar')
                ->whereNumber('numeroVersao');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/trabalho/correcao/{feedbackId}/download', [TrabalhoPapLeituraController::class, 'downloadCorrecao'])
                ->name('pap.trabalho.correcao.download');

            /*
            |--------------------------------------------------------------------------
            | Banca de Júri do PAP
            |--------------------------------------------------------------------------
            */

            Route::resource('instituicoes.cursos-tutelados.classes.turnos.turmas.pap.banca', BancaJuriPapController::class)
                ->parameters([
                    'instituicoes' => 'instituicao',
                    'cursos-tutelados' => 'cursoTutelado',
                    'classes' => 'cursoClasse',
                    'turnos' => 'cursoClasseTurno',
                    'turmas' => 'turma',
                    'pap' => 'grupoPap',
                    'banca' => 'bancaJuriPap',
                ])->only(['create', 'store', 'edit', 'update', 'destroy']);

            /*
            |--------------------------------------------------------------------------
            | Folha de Aprovação do PAP
            |--------------------------------------------------------------------------
            */

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/folha-aprovacao', [FolhaAprovacaoController::class, 'folhaAprovacao'])
                ->name('turma.pap.folha-aprovacao');

            /*
            |--------------------------------------------------------------------------
            | Aprovação de Grupos PAP
            |--------------------------------------------------------------------------
            */

            Route::post('grupo-pap-aprovacao/{grupoPap}/aprovar', [AprovarTemaPapCoordenacaoController::class, 'store'])
                ->name('grupo-pap-aprovacao.aprovar');

            Route::post('grupo-pap-aprovacao/{grupoPap}/reprovar', [ReprovarTemaPapCoordenacaoController::class, 'store'])
                ->name('grupo-pap-aprovacao.reprovar');

            Route::post('grupo-pap-aprovacao/{grupoPap}/solicitar-melhoria', [SolicitarMelhoriaTemaPapCoordenacaoController::class, 'store'])
                ->name('grupo-pap-aprovacao.solicitar-melhoria');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/solicitar-melhoria-coordenacao', [SolicitarMelhoriaTemaPapCoordenacaoController::class, 'create'])
                ->name('grupo-pap-aprovacao.solicitar-melhoria-coordenacao.form');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/aprovar-coordenacao', [AprovarTemaPapCoordenacaoController::class, 'create'])
                ->name('grupo-pap-aprovacao.aprovar-coordenacao.form');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/reprovar-coordenacao', [ReprovarTemaPapCoordenacaoController::class, 'create'])
                ->name('grupo-pap-aprovacao.reprovar-coordenacao.form');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/aprovar-tutor', [AprovarTemaPapTutorController::class, 'create'])
                ->name('grupo-pap-aprovacao.aprovar-tutor.form');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/aprovar-tutor', [AprovarTemaPapTutorController::class, 'store'])
                ->name('grupo-pap-aprovacao.aprovar-tutor');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/solicitar-melhoria-tutor', [SolicitarMelhoriaTemaPapTutorController::class, 'create'])
                ->name('grupo-pap-aprovacao.solicitar-melhoria-tutor.form');

            Route::post('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/pap/{grupoPap}/solicitar-melhoria-tutor', [SolicitarMelhoriaTemaPapTutorController::class, 'store'])
                ->name('grupo-pap-aprovacao.solicitar-melhoria-tutor');

            Route::get('grupo-pap-aprovacao/{grupoPap}/editar', [TemaPapController::class, 'edit'])
                ->name('grupo-pap-aprovacao.editar');

            Route::put('grupo-pap-aprovacao/{grupoPap}', [TemaPapController::class, 'update'])
                ->name('grupo-pap-aprovacao.atualizar');

            Route::post('grupo-pap-aprovacao/{grupoPap}/reenviar', [ReenviarTemaPapCoordenacaoController::class, 'store'])
                ->name('grupo-pap-aprovacao.reenviar');

            /*
            |--------------------------------------------------------------------------
            | Relatórios de Propinas
            |--------------------------------------------------------------------------
            */

            Route::get('turmas/{turma}/relatorio-propinas', [RelatorioPropinaController::class, 'porTurma'])
                ->name('turmas.relatorio-propinas');

            Route::get('turmas/{turma}/relatorio-propinas/pdf', [RelatorioPropinaController::class, 'pdf'])
                ->name('turmas.relatorio-propinas.pdf');

            /*
            |--------------------------------------------------------------------------
            | Recibos
            |--------------------------------------------------------------------------
            */

            Route::get('pagamentos/{pagamento}/recibo', [ReciboController::class, 'exibir'])
                ->name('pagamentos.recibo');

            Route::get('pagamentos/{pagamento}/recibo/exportar', [ReciboController::class, 'exportar'])
                ->name('pagamentos.recibo.exportar');

            /*
            |--------------------------------------------------------------------------
            | Notificações
            |--------------------------------------------------------------------------
            */

            Route::get('notificacoes/sino', [NotificacaoController::class, 'sino'])
                ->name('notificacoes.sino');

            Route::get('notificacoes', [NotificacaoController::class, 'index'])
                ->name('notificacoes.index');

            Route::post('notificacoes/ler-todas', [NotificacaoController::class, 'markAllAsRead'])
                ->name('notificacoes.ler-todas');

            Route::post('notificacoes/{id}/ler', [NotificacaoController::class, 'markAsRead'])
                ->name('notificacoes.ler');

            Route::get('notificacoes/{notification}', [NotificacaoController::class, 'show'])
                ->name('notificacoes.show');

            Route::post('notificacoes/{notification}/tutela/aprovar', [NotificacaoController::class, 'aprovarTutela'])
                ->name('notificacoes.tutela.aprovar');

            Route::post('notificacoes/{notification}/tutela/rejeitar', [NotificacaoController::class, 'rejeitarTutela'])
                ->name('notificacoes.tutela.rejeitar');

            // ===== DIRETOR =====
            Route::prefix('diretor')->name('diretor.')->group(function () {
                Route::get('prazos/lista', [PrazoProvaController::class, 'lista'])
                    ->name('prazos.lista');
                Route::resource('prazos', PrazoProvaController::class)->except(['destroy']);
                Route::post('prazos/{prazo}/prorrogar', [PrazoProvaController::class, 'prorrogar'])->name('prazos.prorrogar');
                Route::post('prazos/{prazo}/fechar', [PrazoProvaController::class, 'fechar'])->name('prazos.fechar');
                Route::get('prazos/{prazo}/status', [PrazoProvaController::class, 'status'])->name('prazos.status');
                Route::get('prazos/create', [PrazoProvaController::class, 'create'])->name('prazos.create');
                Route::patch('justificativas/{justificativa}/avaliar', [PrazoProvaController::class, 'avaliar'])->name('justificativas.avaliar');
                Route::patch('submissoes/{submissao}/avaliar', [AvaliacaoProvaController::class, 'update'])->name('submissoes.avaliar');
            });

            // ===== PROFESSOR =====
            Route::prefix('professor')->name('professor.')->group(function () {
                // Provas
                Route::get('provas', [SubmissaoProvaController::class, 'index'])->name('provas.index');
                Route::get('provas/submeter/{prazo}', [SubmissaoProvaController::class, 'create'])->name('provas.submeter');
                Route::post('provas/submeter/{prazo}', [SubmissaoProvaController::class, 'store'])->name('provas.store');
                Route::get('provas/{submissao}/arquivo/{tipo}', [SubmissaoProvaController::class, 'arquivo'])->name('provas.arquivo');

                // Justificativas
                Route::get('/prazos/{prazo}/turmas/{turma}/justificar', [ProfessorJustificativaController::class, 'create'])->name('justificar.create');
                Route::post('/prazos/{prazo}/turmas/{turma}/justificar', [ProfessorJustificativaController::class, 'store'])->name('justificar.store');
                Route::get('/justificativas', [ProfessorJustificativaController::class, 'index'])->name('justificativas.index');

                // ── AULAS / SUMÁRIOS (ações de escrita do professor) ─────
                Route::get('aulas', [AulaController::class, 'index'])->name('aulas.index');
                Route::get('aulas/create', [AulaController::class, 'create'])->name('aulas.create');
                Route::post('aulas', [AulaController::class, 'store'])->name('aulas.store');
                Route::get('aulas/{aula}/edit', [AulaController::class, 'edit'])->name('aulas.edit');
                Route::put('aulas/{aula}', [AulaController::class, 'update'])->name('aulas.update');
                Route::delete('aulas/{aula}', [AulaController::class, 'destroy'])->name('aulas.destroy');
                Route::post('aulas/{aula}/publicar', [AulaController::class, 'publicar'])->name('aulas.publicar');
                Route::post('aulas/{aula}/cancelar', [AulaController::class, 'cancelar'])->name('aulas.cancelar');
            });

            /*
            |--------------------------------------------------------------------------
            | Notas e Grelha Curricular do Aluno
            |--------------------------------------------------------------------------
            */

            Route::get('minhas-notas', [NotaAlunoController::class, 'index'])
                ->middleware('propina.em.dia')
                ->name('notas.aluno.index');

            Route::get('minhas-notas/historico', [HistoricoNotaController::class, 'index'])
                ->middleware('propina.em.dia')
                ->name('notas.aluno.historico');

            Route::get('grelha-curricular', [GrelhaCurricularController::class, 'index'])
                ->middleware('propina.em.dia')
                ->name('grelha-curricular.index');
            Route::prefix('historico/importar')
                ->name('historico.importar.')
                ->group(function () {
                    Route::get(
                        '/novo',
                        [ImportarHistoricoController::class, 'indexPage']
                    )->name('index');

                    Route::post('/preparar', [ImportarHistoricoController::class, 'preparar'])
                        ->name('preparar');

                    Route::get('/{batch}/previa', [ImportarHistoricoController::class, 'previa'])
                        ->name('previa');

                    Route::post('/{batch}/confirmar', [ImportarHistoricoController::class, 'confirmar'])
                        ->name('confirmar');

                    Route::post('/{batch}/cancelar', [ImportarHistoricoController::class, 'cancelar'])
                        ->name('cancelar');

                    Route::post('linha/{row}/resolver', [ImportarHistoricoController::class, 'resolverLinha']);
                    Route::get('{batch}/relatorio', [ImportarHistoricoController::class, 'relatorio']);
                    Route::get('linha/{row}/opcoes', [ImportarHistoricoController::class, 'opcoesResolver']);
                });
            Route::get('conselho-notas', [ConselhoNotaController::class, 'index'])
                ->middleware([
                    'auth:tenant',
                    EnsureEnrollmentNotCancelled::class,
                    'verified',
                    'role:Director|Subdirector|Coordenador',
                    CheckTenantStatus::class,
                ])
                ->name('conselho-notas.index');

            Route::get('conselho-notas/turmas/{turma}', [
                ConselhoNotaController::class,
                'show',
            ])
                ->middleware([
                    'auth:tenant',
                    EnsureEnrollmentNotCancelled::class,
                    'verified',
                    'role:Director|Subdirector|Coordenador',
                    CheckTenantStatus::class,
                ])
                ->name('conselho-notas.turmas.show');

            Route::get('conselho-notas/turmas/{turma}/gestao', [
                ConselhoNotaController::class,
                'gestao',
            ])
                ->middleware([
                    'auth:tenant',
                    EnsureEnrollmentNotCancelled::class,
                    'verified',
                    'role:Director|Subdirector|Coordenador',
                    CheckTenantStatus::class,
                ])
                ->name('conselho-notas.turmas.gestao');

            Route::post('conselho-notas/turmas/{turma}/notas/{nota}/alterar', [
                ConselhoNotaController::class,
                'alterar',
            ])
                ->middleware([
                    'auth:tenant',
                    EnsureEnrollmentNotCancelled::class,
                    'verified',
                    'role:Director|Subdirector|Coordenador',
                    CheckTenantStatus::class,
                ])
                ->name('conselho-notas.turmas.notas.alterar');

            Route::post('conselho-notas/turmas/{turma}/decisoes/{decisao}/reverter', [
                ConselhoNotaController::class,
                'reverter',
            ])
                ->middleware([
                    'auth:tenant',
                    EnsureEnrollmentNotCancelled::class,
                    'verified',
                    'role:Director|Subdirector|Coordenador',
                    CheckTenantStatus::class,
                ])
                ->name('conselho-notas.turmas.decisoes.reverter');

            Route::get('pautas/solicitacoes', [SolicitacaoEdicaoPautaController::class, 'index'])
                ->name('pautas.solicitacoes.index');

            Route::post('pautas/solicitacoes/{solicitacao}/decidir', [SolicitacaoEdicaoPautaController::class, 'decidir'])
                ->name('pautas.solicitacoes.decidir');

            /*
            |--------------------------------------------------------------------------
            | Páginas Estatáticas
            |--------------------------------------------------------------------------
            */

            Route::get('horarios', [HorarioController::class, 'index'])
                ->middleware('can:horarios.viewAny')
                ->name('horarios');

            Route::inertia('propinas/bloqueio', 'tenant/propinas/bloqueio')
                ->name('propinas.divida');

            /*
            |--------------------------------------------------------------------------
            | Documentos Escolares
            |--------------------------------------------------------------------------
            */

            Route::get('documentos', [DocumentosController::class, 'index'])
                ->name('documentos.index');

            Route::get('documentos/pesquisar-aluno', [DocumentosController::class, 'pesquisarAluno'])
                ->name('documentos.pesquisar-aluno');

            Route::match(['GET', 'POST'], 'documentos/exportar', [DocumentosController::class, 'exportar'])
                ->name('documentos.exportar');
        });

    Route::middleware([
        'auth:tenant',
        EnsureEnrollmentNotCancelled::class,
        'verified',
        'role:SuperAdmin|Director|Subdirector|Secretaria|Professor|Aluno|Secretario do Curso|Coordenador',
        CheckTenantStatus::class,
    ])
        ->prefix('dashboard')
        ->name('tenant.dashboard.')
        ->group(function () {
            Route::get('instituicoes/{instituicao}/cursos-tutelados', [CursoTuteladoController::class, 'index'])
                ->name('instituicoes.cursos-tutelados.index');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}', [CursoTuteladoController::class, 'show'])
                ->name('instituicoes.cursos-tutelados.show');

            Route::get(
                'instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/sugestoes-temas/historico',
                [CursoTuteladoController::class, 'historicoSugestoesTemas']
            )->name('instituicoes.cursos-tutelados.sugestoes-temas.historico');
        });

    Route::middleware([
        'auth:tenant',
        EnsureEnrollmentNotCancelled::class,
        'verified',
        'role:SuperAdmin|Director|Subdirector|Secretaria|Professor|Aluno|Secretario do Curso|Coordenador',
        CheckTenantStatus::class,
    ])
        ->prefix('dashboard')
        ->name('tenant.dashboard.')
        ->group(function () {
            Route::get('alunos', [AlunoController::class, 'index'])
                ->name('alunos.index');

            Route::get('alunos/{aluno}', [AlunoController::class, 'show'])
                ->name('alunos.show');

            Route::get('alunos/{aluno}/historico-manual', [
                HistoricoManualController::class,
                'create',
            ])->name('alunos.historico-manual.create');

            Route::post('alunos/{aluno}/historico-manual', [
                HistoricoManualController::class,
                'store',
            ])->name('alunos.historico-manual.store');

            Route::get('turmas', [TurmaController::class, 'index'])
                ->name('turmas.index');

            Route::get('inscricoes', [InscricaoController::class, 'index'])
                ->name('inscricoes.index');

            Route::get('inscricoes/create', [InscricaoController::class, 'create'])
                ->name('inscricoes.create');

            Route::get('inscricoes/{inscricao}', [InscricaoController::class, 'show'])
                ->name('inscricoes.show');

            // 2FA de notas desativado temporariamente; middleware preservado para reativação.
            Route::get('pautas', [PautaController::class, 'index'])
                // ->middleware('notes.two-factor:pauta')
                ->name('pautas.index');

            Route::get('pauta/{turma}', [PautaController::class, 'pauta'])
                // ->middleware('notes.two-factor:pauta')
                ->name('pautas.pauta');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}', [CursoClasseController::class, 'show'])
                ->name('cursos-tutelados.classes.show');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}', [ClasseTurnoTurmaController::class, 'show'])
                ->name('instituicoes.cursos-tutelados.classes.turnos.turmas.show');

            Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/alunos/exportar', [ExportarListaAlunosTurmaController::class, 'exportarLocal'])
                ->name('instituicoes.cursos-tutelados.classes.turnos.turmas.alunos.exportar');

            Route::post('inscricoes', [InscricaoController::class, 'store'])
                ->name('inscricoes.store');

            // 2FA de notas desativado temporariamente; middleware preservado para reativação.
            Route::get('historico/{aluno}/lancar', [PreencherHistoricoController::class, 'create'])
                // ->middleware('notes.two-factor:history')
                ->name('preencher-historico.create');

            Route::post('historico/{aluno}/lancar', [PreencherHistoricoController::class, 'store'])
                // ->middleware('notes.two-factor:history')
                ->name('preencher-historico.store');

            Route::post('historico/{aluno}/confirmar', [PreencherHistoricoController::class, 'confirmar'])
                // ->middleware('notes.two-factor:history')
                ->name('preencher-historico.confirmar');
        });

    /*
      |--------------------------------------------------------------------------
      | Rotas para acessar os documentos do curso tutelado
      |--------------------------------------------------------------------------
      */
    Route::get('/storage/{path}', function (string $path) {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(config('filesystems.default'));

        abort_unless($disk->exists($path), 404);

        return $disk->response($path);
    })->where('path', '.*')->name('tenant.storage');
});
