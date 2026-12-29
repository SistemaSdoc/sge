<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Aluno;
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
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaAluno;
use App\Models\Tenant\Turno;
use App\Models\Tenant\User;
use App\Services\Tenant\PreencherHistoricoService;


beforeEach(function (): void {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    // Ligação central SQLite independente da ligação tenant.
    config([
        'database.connections.central' => array_merge(
            config('database.connections.sqlite'),
            ['database' => ':memory:']
        ),
        'tenancy.database.central_connection' => 'central',
    ]);

    DB::purge('central');
    DB::reconnect('central');

    // Estrutura tenant.
    $tenantMigrations = [
        '0001_06_01_121708_create_classes_turnos_disciplinas_table.php',
        '0002_06_01_122212_create_niveis_ensino_table.php',
        '0002_06_01_122213_create_instituicoes_table.php',
        '0006_01_01_000000_create_users_table.php',
        '2026_06_01_125641_create_professores_alunos_table.php',
        '2026_06_01_125720_create_inscricoes_table.php',
        '2026_08_01_072923_add_ano_lectivo_id_to_turma_aluno_table.php',
        '2026_10_08_090617_add_soft_deletes_to_user_tables.php',
        '2026_09_08_140000_remove_local_curso_foreign_key_from_instituicao_curso.php',
        '2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php',
        '2026_09_16_000003_drop_local_ano_lectivos_table.php',
        '2026_06_01_125810_create_notas_table.php',
    ];

    foreach ($tenantMigrations as $index => $migration) {
        $arguments = [
            '--database' => 'sqlite',
            '--path' => database_path('migrations/tenant/'.$migration),
            '--realpath' => true,
            '--no-interaction' => true,
        ];

        $command = $index === 0 ? 'migrate:fresh' : 'migrate';
        $exitCode = Artisan::call($command, $arguments);

        if ($exitCode !== 0) {
            throw new RuntimeException(
                "Falha na migration tenant {$migration}:\n".Artisan::output()
            );
        }
    }

    // Estrutura central: fonte oficial dos anos lectivos.
    $exitCode = Artisan::call('migrate', [
        '--database' => 'central',
        '--path' => database_path('migrations/2026_09_16_000001_create_central_ano_lectivos_table.php'),
        '--realpath' => true,
        '--no-interaction' => true,
    ]);

    if ($exitCode !== 0) {
        throw new RuntimeException(
            "Falha na migration central de anos lectivos:\n".Artisan::output()
        );
    }

    // Estrutura central: cursos e soft deletes.
    foreach ([
        '2026_09_08_125645_create_cursos_table.php',
        '2026_09_08_150000_add_soft_deletes_to_cursos_table.php',
        '2026_09_16_000004_add_ano_inicio_to_central_ano_lectivos_table.php',
    ] as $migration) {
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
});



it('separa matrículas regulares dos vínculos de histórico em curso', function () {
    $instituicao = Instituicao::create([
        'nome' => 'Instituição Teste',
        'sigla' => 'INST',
        'tipo' => 'instituto',
        'email' => 'teste@example.com',
        'telefone' => '123456789',
        'provincia' => 'Luanda',
        'endereco' => 'Rua Teste',
        'status' => 1,
    ]);

    $curso = Curso::create([
        'nome' => 'Curso Teste',
        'duracao_anos' => 3,
        'descricao' => 'Descrição',
        'status' => 1,
    ]);

    $anoLectivo = AnoLectivo::create([
        'data_inicio' => now()->subYear(),
        'data_fim' => now()->addYear(),
    ]);

    $instituicaoCurso = InstituicaoCurso::create([
        'instituicao_id' => $instituicao->id,
        'curso_id' => $curso->id,
        'duracao_anos' => 3,
    ]);

    $cursoTutelado = CursoTutelado::create([
        'instituicao_curso_id' => $instituicaoCurso->id,
        'instituicao_tutora_id' => $instituicao->id,
    ]);

    $classeActual = Classe::create([
        'nome' => '12ª Classe',
        'nivel_ensino' => 'secundario',
        'ordem' => 12,
    ]);

    $classeAnterior = Classe::create([
        'nome' => '11ª Classe',
        'nivel_ensino' => 'secundario',
        'ordem' => 11,
    ]);

    $turno = Turno::create([
        'nome' => 'Manhã',
    ]);

    $nivelEnsino = NivelEnsino::create([
        'nome' => 'Secundário',
        'ordem' => 1,
        'activo' => true,
    ]);

    $cursoClasseActual = CursoClasse::create([
        'classe_id' => $classeActual->id,
        'curso_tutelado_id' => $cursoTutelado->id,
        'nivel_ensino_id' => $nivelEnsino->id,
    ]);

    $cursoClasseAnterior = CursoClasse::create([
        'classe_id' => $classeAnterior->id,
        'curso_tutelado_id' => $cursoTutelado->id,
        'nivel_ensino_id' => $nivelEnsino->id,
    ]);

    $cursoClasseTurnoActual = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasseActual->id,
        'turno_id' => $turno->id,
    ]);

    $cursoClasseTurnoAnterior = CursoClasseTurno::create([
        'curso_classe_id' => $cursoClasseAnterior->id,
        'turno_id' => $turno->id,
    ]);

    $candidato = Candidato::create([
        'nome' => 'Aluno Teste',
        'bi' => '123456789LA01',
        'numero_estudante' => '1001',
        'morada' => 'Rua de Teste',
        'telefone' => '911111111',
        'email' => 'aluno@example.com',
    ]);

    $inscricao = Inscricao::create([
        'curso_classe_turno_id' => $cursoClasseTurnoActual->id,
        'candidato_id' => $candidato->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'status' => 'aprovado',
    ]);

    $user = User::factory()->create();

    $aluno = Aluno::create([
        'inscricao_id' => $inscricao->id,
        'user_id' => $user->id,
        'matricula' => 'MAT-TESTE-001',
        'situacao' => 'activo',
    ]);

    $turmaAnterior = Turma::create([
        'nome' => '11A',
        'curso_classe_turno_id' => $cursoClasseTurnoAnterior->id,
        'max_alunos' => 30,
        'ano_lectivo_id' => $anoLectivo->id,
    ]);

    $matriculaRegular = TurmaAluno::create([
        'aluno_id' => $aluno->id,
        'turma_id' => $turmaAnterior->id,
        'ano_lectivo_id' => $anoLectivo->id,
        'activo' => true,
    ]);

    $service = app(PreencherHistoricoService::class);
    $pendentesSemHistorico = $service->obterClassesFaltando($aluno);

    expect($pendentesSemHistorico)->toHaveCount(1)
        ->and($pendentesSemHistorico[0]['em_curso'])->toBeFalse()
        ->and($pendentesSemHistorico[0]['turma_aluno_id'])->toBeNull();

    $turmaAlunoHistorico = $service->criarTurmaAlunoHistorico(
        $aluno,
        $turmaAnterior->id,
        $instituicao->id,
    );

    expect((bool) $turmaAlunoHistorico->is_historico)->toBeTrue()
        ->and($turmaAlunoHistorico->id)->not->toBe($matriculaRegular->id)
        ->and((bool) $matriculaRegular->fresh()->is_historico)->toBeFalse();

    $pendentes = $service->obterClassesFaltando($aluno);

    expect($pendentes)->toHaveCount(1)
        ->and($pendentes[0]['em_curso'])->toBeTrue()
        ->and($pendentes[0]['turma_aluno_id'])->not->toBeNull()
        ->and($pendentes[0]['classe'])->toBe('11ª Classe');
});
