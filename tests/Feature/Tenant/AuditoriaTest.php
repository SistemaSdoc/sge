<?php

use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\Aviso;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\User;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutMiddleware([
        InitializeTenancyByDomain::class,
        PreventAccessFromCentralDomains::class,
    ]);

    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    Artisan::call('migrate:fresh', [
        '--database' => 'sqlite',
        '--path' => database_path('migrations/tenant'),
        '--realpath' => true,
        '--no-interaction' => true,
    ]);
});

it('shows filtered audit events to a director', function (): void {
    $director = User::factory()->create();
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $matchingEvent = AuditEvent::query()->create([
        'actor_id' => $director->id,
        'actor_name' => $director->nome,
        'actor_email' => $director->email,
        'action' => AuditEvent::ACTION_USER_CREATED,
        'subject_type' => 'User',
        'subject_id' => (string) fake()->uuid(),
        'subject_label' => 'Utilizador de teste',
        'changes' => ['roles' => ['before' => [], 'after' => ['Professor']]],
        'occurred_at' => now()->subMinute(),
    ]);

    AuditEvent::query()->create([
        'actor_id' => $director->id,
        'actor_name' => $director->nome,
        'actor_email' => $director->email,
        'action' => AuditEvent::ACTION_LOGIN,
        'occurred_at' => now(),
    ]);

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/auditoria?action=users.created')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/diretor/auditoria/index')
            ->where('events.total', 1)
            ->where('events.data.0.id', $matchingEvent->id)
            ->where('events.data.0.action_label', 'Utilizador criado')
            ->where('events.data.0.changes.roles.after.0', 'Professor'));
});

it('filters audit events by category and exposes the category options', function (): void {
    $director = User::factory()->create();
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $lessonEvent = AuditEvent::query()->create([
        'actor_id' => $director->id,
        'actor_name' => $director->nome,
        'actor_email' => $director->email,
        'action' => AuditEvent::ACTION_LESSON_CREATED,
        'subject_type' => 'Aula',
        'subject_id' => (string) fake()->uuid(),
        'subject_label' => 'Aula de Matemática',
        'occurred_at' => now(),
    ]);
    $deadlineEvent = AuditEvent::query()->create([
        'actor_id' => $director->id,
        'actor_name' => $director->nome,
        'actor_email' => $director->email,
        'action' => AuditEvent::ACTION_EXAM_DEADLINE_CREATED,
        'subject_type' => 'PrazoProva',
        'subject_id' => (string) fake()->uuid(),
        'subject_label' => 'Prova-Trimestral — 1.º trimestre',
        'occurred_at' => now(),
    ]);
    $papEvent = AuditEvent::query()->create([
        'actor_id' => $director->id,
        'actor_name' => $director->nome,
        'actor_email' => $director->email,
        'action' => AuditEvent::ACTION_PAP_GROUP_CREATED,
        'subject_type' => 'GrupoPap',
        'subject_id' => (string) fake()->uuid(),
        'subject_label' => 'Grupo PAP',
        'occurred_at' => now(),
    ]);
    $calendarEvent = AuditEvent::query()->create([
        'actor_id' => $director->id,
        'actor_name' => $director->nome,
        'actor_email' => $director->email,
        'action' => AuditEvent::ACTION_EXAM_CALENDAR_CREATED,
        'subject_type' => 'CalendarioProva',
        'subject_id' => (string) fake()->uuid(),
        'subject_label' => 'Calendário de provas',
        'occurred_at' => now(),
    ]);
    $papActionIndex = array_search(AuditEvent::ACTION_PAP_GROUP_CREATED, array_keys(AuditEvent::ACTION_LABELS), true);
    $calendarActionIndex = array_search(AuditEvent::ACTION_EXAM_CALENDAR_CREATED, array_keys(AuditEvent::ACTION_LABELS), true);

    AuditEvent::query()->create([
        'actor_id' => $director->id,
        'actor_name' => $director->nome,
        'actor_email' => $director->email,
        'action' => AuditEvent::ACTION_LOGIN,
        'occurred_at' => now(),
    ]);

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/auditoria?category=lessons')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.total', 1)
            ->where('events.data.0.id', $lessonEvent->id)
            ->where('filters.category', 'lessons')
            ->where('actions.6', [
                'value' => 'lessons.created',
                'label' => 'Aula registada',
                'category' => 'lessons',
            ])
            ->where('actions.17', [
                'value' => 'exams.deadline_created',
                'label' => 'Prazo de prova criado',
                'category' => 'exams',
            ])
            ->where("actions.{$papActionIndex}", [
                'value' => AuditEvent::ACTION_PAP_GROUP_CREATED,
                'label' => 'Grupo PAP criado',
                'category' => 'pap',
            ])
            ->where("actions.{$calendarActionIndex}", [
                'value' => AuditEvent::ACTION_EXAM_CALENDAR_CREATED,
                'label' => 'Calendário de provas criado',
                'category' => 'exam_calendars',
            ])
            ->where('categories', [
                ['value' => 'auth', 'label' => 'Acessos'],
                ['value' => 'users', 'label' => 'Utilizadores e permissões'],
                ['value' => 'lessons', 'label' => 'Aulas e sumários'],
                ['value' => 'grades', 'label' => 'Notas e pautas'],
                ['value' => 'grade_edit', 'label' => 'Pedidos de edição de pauta'],
                ['value' => 'exams', 'label' => 'Provas e prazos'],
                ['value' => 'students', 'label' => 'Alunos'],
                ['value' => 'enrollment', 'label' => 'Matrículas'],
                ['value' => 'academic_history', 'label' => 'Histórico académico'],
                ['value' => 'pap', 'label' => 'Provas de Aptidão Profissional'],
                ['value' => 'payments', 'label' => 'Pagamentos'],
                ['value' => 'fees', 'label' => 'Propinas'],
                ['value' => 'payables', 'label' => 'Itens pagáveis'],
                ['value' => 'school_structure', 'label' => 'Estrutura escolar'],
                ['value' => 'teachers', 'label' => 'Professores e atribuições'],
                ['value' => 'announcements', 'label' => 'Avisos'],
                ['value' => 'documents', 'label' => 'Documentos'],
                ['value' => 'exam_calendars', 'label' => 'Calendários de provas'],
            ]));

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/auditoria?category=exams')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.total', 1)
            ->where('events.data.0.id', $deadlineEvent->id)
            ->where('events.data.0.action_label', 'Prazo de prova criado'));

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/auditoria?category=pap')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.total', 1)
            ->where('events.data.0.id', $papEvent->id)
            ->where('events.data.0.action_label', 'Grupo PAP criado'));

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/auditoria?category=exam_calendars')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.total', 1)
            ->where('events.data.0.id', $calendarEvent->id)
            ->where('events.data.0.action_label', 'Calendário de provas criado'));
});

it('rejects unknown audit categories', function (): void {
    $director = User::factory()->create();
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/auditoria?category=unknown')
        ->assertSessionHasErrors('category');
});

it('shows teacher grade changes with a translated audit action', function (): void {
    $director = User::factory()->create();
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));

    AuditEvent::query()->create([
        'actor_id' => $director->id,
        'actor_name' => $director->nome,
        'actor_email' => $director->email,
        'action' => AuditEvent::ACTION_GRADES_UPDATED,
        'subject_type' => 'Aluno',
        'subject_id' => (string) fake()->uuid(),
        'subject_label' => 'Ana — Turma A — Matemática',
        'changes' => [
            'MAC — 1.º trimestre' => ['before' => 12, 'after' => 15],
        ],
        'occurred_at' => now(),
    ]);

    $this->actingAs($director, 'tenant')
        ->get('/dashboard/auditoria?action=grades.updated')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant/diretor/auditoria/index')
            ->where('events.total', 1)
            ->where('events.data.0.action_label', 'Notas lançadas ou alteradas')
            ->where('events.data.0.subject_label', 'Ana — Turma A — Matemática')
            ->where('events.data.0.changes', [
                'MAC — 1.º trimestre' => ['before' => 12, 'after' => 15],
            ]));
});

it('records the actor and change details for tenant actions', function (): void {
    $actor = User::factory()->create(['nome' => 'Diretora de Teste']);
    $subject = User::factory()->create(['nome' => 'Professor de Teste']);
    $request = Request::create('/dashboard/users', 'PUT', [], [], [], [
        'REMOTE_ADDR' => '192.0.2.10',
        'HTTP_USER_AGENT' => 'Audit test agent',
    ]);

    $event = app(TenantAuditLogger::class)->record(
        $request,
        $actor,
        AuditEvent::ACTION_USER_UPDATED,
        $subject,
        $subject->nome,
        ['nome' => ['before' => 'Nome Antigo', 'after' => 'Professor de Teste']],
    );

    $this->assertModelExists($event);
    expect($event->actor_id)->toBe($actor->id)
        ->and($event->actor_name)->toBe('Diretora de Teste')
        ->and($event->subject_label)->toBe('Professor de Teste')
        ->and($event->ip_address)->toBe('192.0.2.10')
        ->and($event->changes['nome']['before'])->toBe('Nome Antigo');
});

it('audits a director creating a tenant user', function (): void {
    Notification::fake();

    $director = User::factory()->create();
    $director->assignRole(Role::findOrCreate('Director', 'tenant'));
    $director->givePermissionTo(Permission::findOrCreate('usuarios.create', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->post('/dashboard/users', [
            'nome' => 'Novo Utilizador',
            'email' => 'novo.utilizador@test.local',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'roles' => [],
        ])
        ->assertRedirect(route('tenant.dashboard.users.index'));

    $createdUser = User::query()->where('email', 'novo.utilizador@test.local')->firstOrFail();

    $this->assertDatabaseHas('audit_events', [
        'actor_id' => $director->id,
        'action' => AuditEvent::ACTION_USER_CREATED,
        'subject_id' => $createdUser->id,
    ]);

    $createdEvent = AuditEvent::query()->where('subject_id', $createdUser->id)->firstOrFail();

    expect($createdEvent->changes['roles']['after'])->toBe([]);
});

it('audits announcement creation without retaining its body', function (): void {
    $institution = Instituicao::query()->create([
        'nome' => 'Instituto de Teste',
        'tipo' => 'instituto',
    ]);
    $director = User::factory()->create(['instituicao_id' => $institution->id]);
    $director->givePermissionTo(Permission::findOrCreate('avisos.create', 'tenant'));

    $this->actingAs($director, 'tenant')
        ->post('/dashboard/avisos', [
            'titulo' => 'Alteração administrativa',
            'descricao' => 'Conteúdo que não deve constar no registo de auditoria.',
            'tipo' => 'aviso',
            'data' => '2026-12-14',
            'ativo' => true,
            'destinatario' => 'todos',
        ])
        ->assertRedirect(route('tenant.dashboard.avisos.index'));

    $announcement = Aviso::query()->firstOrFail();
    $event = AuditEvent::query()
        ->where('action', AuditEvent::ACTION_ANNOUNCEMENT_CREATED)
        ->firstOrFail();

    expect($event->actor_id)->toBe($director->id)
        ->and($event->subject_id)->toBe($announcement->id)
        ->and($event->changes)->toBe([
            'tipo' => 'aviso',
            'data' => '2026-12-14',
            'ativo' => true,
            'destinatario' => 'todos',
        ])
        ->and($event->changes)->not->toHaveKey('descricao');
});

it('forbids users without the director role from viewing tenant audit events', function (): void {
    $professor = User::factory()->create();
    $professor->assignRole(Role::findOrCreate('Professor', 'tenant'));

    $this->actingAs($professor, 'tenant')
        ->get('/dashboard/auditoria')
        ->assertForbidden();
});

it('redirects guests to tenant login before showing audit events', function (): void {
    $this->get('/dashboard/auditoria')
        ->assertRedirect(route('tenant.login'));
});
