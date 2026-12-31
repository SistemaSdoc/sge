<?php

use App\Models\Tenant\Planificacao;
use App\Models\Tenant\User;
use App\Notifications\Professor\PlanificacaoPublicadaNotificacao;
use App\Services\Tenant\NotificacaoPlanificacaoService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

function notificacaoUuid(string $chave): string
{
    return match ($chave) {
        'instituicao-1' => '11111111-1111-4111-8111-111111111111',

        'ano-2026' => '22222222-2222-4222-8222-222222222026',
        'ano-2025' => '22222222-2222-4222-8222-222222222025',

        'curso-A' => '33333333-3333-4333-8333-33333333300a',
        'curso-B' => '33333333-3333-4333-8333-33333333300b',

        'classe-10' => '44444444-4444-4444-8444-444444444010',
        'classe-11' => '44444444-4444-4444-8444-444444444011',

        'matematica' => '55555555-5555-4555-8555-55555555500a',
        'fisica' => '55555555-5555-4555-8555-55555555500b',

        default => throw new InvalidArgumentException(
            "Identificador de teste desconhecido: {$chave}"
        ),
    };
}

function notificacaoCriarBaseAcademica(): void
{
    $agora = now();

    DB::table('instituicoes')->insert([
        'id' => notificacaoUuid('instituicao-1'),
        'nome' => 'Instituição de Teste',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'status' => 1,
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    foreach ([
        'ano-2026' => [
            'nome' => '2025/2026',
            'ano_inicio' => 2025,
            'data_inicio' => '2025-09-01 00:00:00',
            'data_fim' => '2026-07-31 23:59:59',
            'activo' => true,
            'estado' => 'em_curso',
        ],
        'ano-2025' => [
            'nome' => '2024/2025',
            'ano_inicio' => 2024,
            'data_inicio' => '2024-09-01 00:00:00',
            'data_fim' => '2025-07-31 23:59:59',
            'activo' => false,
            'estado' => 'encerrado',
        ],
    ] as $chave => $dados) {
        DB::connection('central')->table('ano_lectivos')->insert([
            'id' => notificacaoUuid($chave),
            'nome' => $dados['nome'],
            'ano_inicio' => $dados['ano_inicio'],
            'data_inicio' => $dados['data_inicio'],
            'data_fim' => $dados['data_fim'],
            'activo' => $dados['activo'],
            'estado' => $dados['estado'],
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);
    }

    DB::table('niveis_ensino')->insert([
        'id' => (string) Str::uuid(),
        'nome' => 'Ensino Secundário',
        'ordem' => 1,
        'activo' => true,
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    foreach ([
        'classe-10' => '10.ª Classe',
        'classe-11' => '11.ª Classe',
    ] as $chave => $nome) {
        DB::table('classes')->insert([
            'id' => notificacaoUuid($chave),
            'nome' => $nome,
            'nivel_ensino' => 'Secundário',
            'emite_certificado' => false,
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);
    }

    DB::table('turnos')->insert([
        'id' => (string) Str::uuid(),
        'nome' => 'Manhã',
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    foreach ([
        'curso-A' => 'Curso A',
        'curso-B' => 'Curso B',
    ] as $chave => $nome) {
        $cursoId = (string) Str::uuid();
        $instituicaoCursoId = (string) Str::uuid();

        DB::connection('central')->table('cursos')->insert([
            'id' => $cursoId,
            'nome' => $nome,
            'duracao_anos' => 4,
            'status' => 1,
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);

        DB::table('instituicao_curso')->insert([
            'id' => $instituicaoCursoId,
            'curso_id' => $cursoId,
            'instituicao_id' => notificacaoUuid('instituicao-1'),
            'duracao_anos' => 4,
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);

        DB::table('curso_tutelado')->insert([
            'id' => notificacaoUuid($chave),
            'instituicao_curso_id' => $instituicaoCursoId,
            'instituicao_tutora_id' => notificacaoUuid('instituicao-1'),
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);
    }

    DB::table('roles')->insert([
        'name' => 'Aluno',
        'guard_name' => 'tenant',
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);
}

function notificacaoCriarEstruturaAcademica(
    string $sufixo,
    array $dados = []
): array {
    $agora = now();

    $classeId = notificacaoUuid($dados['classe_id'] ?? 'classe-10');
    $cursoTuteladoId = notificacaoUuid($dados['curso_id'] ?? 'curso-A');
    $anoId = notificacaoUuid($dados['ano_turma'] ?? 'ano-2026');
    $anoGrelhaId = notificacaoUuid($dados['ano_grelha'] ?? 'ano-2026');
    $disciplinaId = notificacaoUuid($dados['disciplina_id'] ?? 'matematica');

    $nivelId = DB::table('niveis_ensino')
        ->where('nome', 'Ensino Secundário')
        ->value('id');

    $turnoId = DB::table('turnos')
        ->where('nome', 'Manhã')
        ->value('id');

    $ccId = (string) Str::uuid();
    $cctId = (string) Str::uuid();
    $grelhaId = (string) Str::uuid();

    DB::table('curso_classe')->insert([
        'id' => $ccId,
        'curso_tutelado_id' => $cursoTuteladoId,
        'classe_id' => $classeId,
        'nivel_ensino_id' => $nivelId,
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    DB::table('curso_classe_turno')->insert([
        'id' => $cctId,
        'turno_id' => $turnoId,
        'curso_classe_id' => $ccId,
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    DB::table('classe_turno_disciplina')->insert([
        'id' => $grelhaId,
        'curso_classe_turno_id' => $cctId,
        'disciplina_id' => $disciplinaId,
        'ano_lectivo_id' => $anoGrelhaId,
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    return [
        'curso_classe_id' => $ccId,
        'curso_classe_turno_id' => $cctId,
        'grelha_id' => $grelhaId,
        'classe_id' => $classeId,
        'curso_tutelado_id' => $cursoTuteladoId,
        'ano_turma_id' => $anoId,
        'ano_grelha_id' => $anoGrelhaId,
        'disciplina_id' => $disciplinaId,
    ];
}

beforeEach(function () {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    config([
        'database.connections.central' => array_merge(
            config('database.connections.sqlite'),
            ['database' => ':memory:']
        ),
        'tenancy.database.central_connection' => 'central',
    ]);

    DB::purge('central');
    DB::reconnect('central');

    $tenantMigrations = [
        '0001_06_01_121708_create_classes_turnos_disciplinas_table.php',
        '0002_06_01_122212_create_niveis_ensino_table.php',
        '0002_06_01_122213_create_instituicoes_table.php',
        '0006_01_01_000000_create_users_table.php',
        '2026_06_01_125641_create_professores_alunos_table.php',
        '2026_10_08_090617_add_soft_deletes_to_user_tables.php',
        '2026_06_01_125720_create_inscricoes_table.php',
        '2026_08_01_072923_add_ano_lectivo_id_to_turma_aluno_table.php',
        '2026_07_05_071936_create_permission_tables.php',
        '2026_09_08_140000_remove_local_curso_foreign_key_from_instituicao_curso.php',
        '2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php',
        '2026_09_16_000003_drop_local_ano_lectivos_table.php',
    ];

    foreach ($tenantMigrations as $index => $migration) {
        $exitCode = Artisan::call(
            $index === 0 ? 'migrate:fresh' : 'migrate',
            [
                '--database' => 'sqlite',
                '--path' => database_path('migrations/tenant/'.$migration),
                '--realpath' => true,
                '--no-interaction' => true,
            ]
        );

        if ($exitCode !== 0) {
            throw new RuntimeException(
                "Falha na migration tenant {$migration}:\n".Artisan::output()
            );
        }
    }

    $centralMigrations = [
    '0001_06_01_121708_create_classes_turnos_disciplinas_table.php',
    '0002_06_01_122212_create_niveis_ensino_table.php',
    '0002_06_01_122213_create_instituicoes_table.php',
    '0006_01_01_000000_create_users_table.php',
    '2026_06_01_125641_create_professores_alunos_table.php',
    '2026_06_01_125720_create_inscricoes_table.php',
    '2026_10_08_090617_add_soft_deletes_to_user_tables.php',
    '2026_08_01_072923_add_ano_lectivo_id_to_turma_aluno_table.php',
    '2026_07_05_071936_create_permission_tables.php',
    '2026_09_08_140000_remove_local_curso_foreign_key_from_instituicao_curso.php',
    '2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php',
    '2026_09_16_000003_drop_local_ano_lectivos_table.php',
];

    foreach ($centralMigrations as $migration) {
        $exitCode = Artisan::call('migrate', [
            '--database' => 'central',
            '--path' => database_path('migrations/'.$migration),
            '--realpath' => true,
            '--no-interaction' => true,
        ]);

        if ($exitCode !== 0) {
            throw new RuntimeException(
                "Falha na migration central {$migration}:\n".Artisan::output()
            );
        }
    }

    notificacaoCriarBaseAcademica();
});

function notificacaoCriarRoleAluno(): int
{
    return (int) DB::table('roles')
        ->where('name', 'Aluno')
        ->where('guard_name', 'tenant')
        ->value('id');
}

function notificacaoCriarAluno(
    string $sufixo,
    ?int $roleId = null
): User {
    $agora = now();

    $userId = (string) Str::uuid();
    $alunoId = (string) Str::uuid();
    $candidatoId = (string) Str::uuid();

    $estrutura = notificacaoCriarEstruturaAcademica(
        "inscricao-{$sufixo}"
    );

    DB::table('users')->insert([
        'id' => $userId,
        'instituicao_id' => notificacaoUuid('instituicao-1'),
        'nome' => "Aluno {$sufixo}",
        'email' => "{$sufixo}-".Str::uuid().'@example.test',
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    DB::table('candidatos')->insert([
        'id' => $candidatoId,
        'user_id' => $userId,
        'nome' => "Candidato {$sufixo}",
        'bi' => 'BI-'.Str::uuid(),
        'numero_estudante' => 'EST-'.Str::uuid(),
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    $inscricaoId = (string) Str::uuid();

    DB::table('inscricoes')->insert([
        'id' => $inscricaoId,
        'curso_classe_turno_id' => $estrutura['curso_classe_turno_id'],
        'candidato_id' => $candidatoId,
        'ano_lectivo_id' => notificacaoUuid('ano-2026'),
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    DB::table('alunos')->insert([
        'id' => $alunoId,
        'inscricao_id' => $inscricaoId,
        'user_id' => $userId,
        'instituicao_id' => notificacaoUuid('instituicao-1'),
        'matricula' => 'MAT-'.Str::uuid(),
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    if ($roleId !== null) {
        DB::table('model_has_roles')->insert([
            'role_id' => $roleId,
            'model_type' => User::class,
            'model_id' => $userId,
        ]);
    }

    return User::findOrFail($userId);
}

function notificacaoCriarMatricula(
    string $sufixo,
    string $alunoId,
    array $dados = []
): void {
    $anoMatriculaId = notificacaoUuid(
        $dados['ano_matricula'] ?? 'ano-2026'
    );

    $anoTurmaId = notificacaoUuid(
        $dados['ano_turma'] ?? 'ano-2026'
    );

    $activo = $dados['activo'] ?? true;

    $estrutura = notificacaoCriarEstruturaAcademica(
        $sufixo,
        $dados
    );

    $agora = now();
    $turmaId = (string) Str::uuid();

    DB::table('turmas')->insert([
        'id' => $turmaId,
        'nome' => "Turma {$sufixo}",
        'curso_classe_turno_id' => $estrutura['curso_classe_turno_id'],
        'ano_lectivo_id' => $anoTurmaId,
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);

    DB::table('turma_aluno')->insert([
        'id' => (string) Str::uuid(),
        'turma_id' => $turmaId,
        'aluno_id' => $alunoId,
        'activo' => $activo,
        'situacao' => $activo ? 'activo' : 'inactivo',
        'is_historico' => false,
        'ano_lectivo_id' => $anoMatriculaId,
        'created_at' => $agora,
        'updated_at' => $agora,
    ]);
}

function notificacaoCriarPlanificacao(): Planificacao
{
    $planificacao = new Planificacao([
        'id' => (string) Str::uuid(),
        'instituicao_id' => notificacaoUuid('instituicao-1'),
        'ano_letivo_id' => notificacaoUuid('ano-2026'),
        'curso_id' => notificacaoUuid('curso-A'),
        'classe_id' => notificacaoUuid('classe-10'),
        'disciplina_id' => notificacaoUuid('matematica'),
        'periodo' => '1.º Trimestre',
        'titulo' => 'Planificação de Matemática',
        'versao_atual' => 1,
    ]);

    $planificacao->setRelation(
        'disciplina',
        (object) ['nome' => 'Matemática']
    );

    $planificacao->setRelation(
        'classe',
        (object) ['nome' => '10.ª Classe']
    );

    $planificacao->setRelation(
        'anoLectivo',
        (object) ['nome' => '2025/2026']
    );

    $planificacao->setRelation(
        'curso',
        (object) ['nome' => 'Curso A']
    );

    return $planificacao;
}

function notificacaoExecutar(): array
{
    return app(NotificacaoPlanificacaoService::class)
        ->notificarPublicacao(notificacaoCriarPlanificacao(), 1);
}

it('notifica o aluno com matrícula activa e correspondência académica completa', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id);

    expect(notificacaoExecutar())->toBe([
        'professores' => 0,
        'alunos' => 1,
    ]);

    Notification::assertSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não notifica o aluno com matrícula inactiva', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'activo' => false,
    ]);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não notifica o aluno de outro ano lectivo', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'ano_matricula' => 'ano-2025',
        'ano_turma' => 'ano-2025',
        'ano_grelha' => 'ano-2025',
    ]);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não notifica o aluno de outra classe', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'classe_id' => 'classe-11',
    ]);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não notifica o aluno de outro curso', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'curso_id' => 'curso-B',
    ]);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não notifica o aluno quando a disciplina não pertence à sua grelha', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'disciplina_id' => 'fisica',
    ]);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não notifica quando o ano da matrícula é diferente do ano da turma', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'ano_matricula' => 'ano-2026',
        'ano_turma' => 'ano-2025',
    ]);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('notifica quando uma das várias matrículas é totalmente compatível', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'classe_id' => 'classe-11',
    ]);

    notificacaoCriarMatricula('2', $user->aluno->id);

    expect(notificacaoExecutar()['alunos'])->toBe(1);

    Notification::assertSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não combina critérios distribuídos por matrículas diferentes', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'ano_matricula' => 'ano-2025',
        'ano_turma' => 'ano-2025',
        'ano_grelha' => 'ano-2025',
        'disciplina_id' => 'fisica',
    ]);

    notificacaoCriarMatricula('2', $user->aluno->id, [
        'classe_id' => 'classe-11',
        'curso_id' => 'curso-B',
    ]);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não notifica quando a grelha curricular pertence a outro ano lectivo', function () {
    Notification::fake();

    $roleId = notificacaoCriarRoleAluno();
    $user = notificacaoCriarAluno('1', $roleId);

    notificacaoCriarMatricula('1', $user->aluno->id, [
        'ano_grelha' => 'ano-2025',
    ]);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});

it('não notifica utilizadores sem o perfil Aluno', function () {
    Notification::fake();

    $user = notificacaoCriarAluno('1');

    notificacaoCriarMatricula('1', $user->aluno->id);

    expect(notificacaoExecutar()['alunos'])->toBe(0);

    Notification::assertNotSentTo(
        $user,
        PlanificacaoPublicadaNotificacao::class
    );
});
