<?php

use App\Models\Tenant\Planificacao;
use App\Models\Tenant\User;
use App\Policies\Tenant\PlanificacaoPolicy;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('turma_aluno', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('turma_id');
        $table->string('aluno_id');
        $table->boolean('activo');
        $table->string('ano_lectivo_id')->nullable();
    });

    Schema::create('turmas', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('curso_classe_turno_id');
        $table->string('ano_lectivo_id')->nullable();
    });

    Schema::create('curso_classe_turno', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('curso_classe_id');
    });

    Schema::create('curso_classe', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('classe_id');
        $table->string('curso_tutelado_id');
    });

    Schema::create('classe_turno_disciplina', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('curso_classe_turno_id');
        $table->string('disciplina_id');
        $table->string('ano_lectivo_id')->nullable();
    });
});

function planificacaoCriarMatricula(
    string $sufixo,
    array $dados = []
): void {
    $alunoId = $dados['aluno_id'] ?? 'aluno-1';

    $anoMatricula = $dados['ano_matricula'] ?? 'ano-2026';
    $anoTurma = $dados['ano_turma'] ?? $anoMatricula;
    $anoGrelha = $dados['ano_grelha'] ?? 'ano-2026';

    $classeId = $dados['classe_id'] ?? 'classe-10';
    $cursoId = $dados['curso_id'] ?? 'curso-A';
    $disciplinaId = $dados['disciplina_id'] ?? 'matematica';

    $activo = $dados['activo'] ?? true;

    $turmaId = "turma-{$sufixo}";
    $cursoClasseTurnoId = "cct-{$sufixo}";
    $cursoClasseId = "cc-{$sufixo}";

    DB::table('turmas')->insert([
        'id' => $turmaId,
        'curso_classe_turno_id' => $cursoClasseTurnoId,
        'ano_lectivo_id' => $anoTurma,
    ]);

    DB::table('curso_classe_turno')->insert([
        'id' => $cursoClasseTurnoId,
        'curso_classe_id' => $cursoClasseId,
    ]);

    DB::table('curso_classe')->insert([
        'id' => $cursoClasseId,
        'classe_id' => $classeId,
        'curso_tutelado_id' => $cursoId,
    ]);

    DB::table('classe_turno_disciplina')->insert([
        'id' => "grelha-{$sufixo}",
        'curso_classe_turno_id' => $cursoClasseTurnoId,
        'disciplina_id' => $disciplinaId,
        'ano_lectivo_id' => $anoGrelha,
    ]);

    DB::table('turma_aluno')->insert([
        'id' => "matricula-{$sufixo}",
        'turma_id' => $turmaId,
        'aluno_id' => $alunoId,
        'activo' => $activo,
        'ano_lectivo_id' => $anoMatricula,
    ]);
}

function planificacaoCriarPlanificacao(): Planificacao
{
    return new Planificacao([
        'ano_letivo_id' => 'ano-2026',
        'curso_id' => 'curso-A',
        'classe_id' => 'classe-10',
        'disciplina_id' => 'matematica',
    ]);
}

function planificacaoAutorizarAluno(Planificacao $planificacao): bool
{
    $user = Mockery::mock(User::class)->makePartial();

    $user->shouldReceive('hasAnyRole')
        ->once()
        ->with(['Director', 'Subdirector', 'Secretaria', 'SuperAdmin'])
        ->andReturn(false);

    $user->shouldReceive('hasRole')
        ->once()
        ->with('Professor')
        ->andReturn(false);

    $user->shouldReceive('hasRole')
        ->once()
        ->with('Aluno')
        ->andReturn(true);

    $user->setRelation('aluno', (object) [
        'id' => 'aluno-1',
    ]);

    return app(PlanificacaoPolicy::class)->view(
        $user,
        $planificacao
    );
}

it('permite consultar quando existe matrícula activa e correspondência académica completa', function () {
    planificacaoCriarMatricula('1');

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeTrue();
});

it('nega consulta quando a matrícula está inactiva', function () {
    planificacaoCriarMatricula('1', ['activo' => false]);

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeFalse();
});

it('nega consulta quando o ano lectivo da matrícula é diferente', function () {
    planificacaoCriarMatricula('1', [
        'ano_matricula' => 'ano-2025',
        'ano_turma' => 'ano-2025',
    ]);

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeFalse();
});

it('nega consulta quando a classe da matrícula é diferente', function () {
    planificacaoCriarMatricula('1', ['classe_id' => 'classe-11']);

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeFalse();
});

it('nega consulta quando o curso da matrícula é diferente', function () {
    planificacaoCriarMatricula('1', ['curso_id' => 'curso-B']);

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeFalse();
});

it('nega consulta quando a disciplina não pertence à grelha curricular', function () {
    planificacaoCriarMatricula('1', ['disciplina_id' => 'fisica']);

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeFalse();
});

it('nega consulta quando o ano lectivo da matrícula não corresponde ao ano da turma', function () {
    planificacaoCriarMatricula('1', [
        'ano_matricula' => 'ano-2026',
        'ano_turma' => 'ano-2025',
    ]);

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeFalse();
});

it('permite consulta quando existe pelo menos uma matrícula totalmente compatível entre várias', function () {
    planificacaoCriarMatricula('1', ['classe_id' => 'classe-11']);
    planificacaoCriarMatricula('2');

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeTrue();
});

it('nega consulta quando os critérios estão distribuídos por matrículas diferentes', function () {
    planificacaoCriarMatricula('1', [
        'ano_matricula' => 'ano-2025',
        'ano_turma' => 'ano-2025',
        'classe_id' => 'classe-10',
        'curso_id' => 'curso-A',
        'disciplina_id' => 'fisica',
    ]);

    planificacaoCriarMatricula('2', [
        'classe_id' => 'classe-11',
        'curso_id' => 'curso-B',
        'disciplina_id' => 'matematica',
    ]);

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeFalse();
});

it('nega consulta quando a grelha curricular pertence a outro ano lectivo', function () {
    planificacaoCriarMatricula('1', ['ano_grelha' => 'ano-2025']);

    expect(planificacaoAutorizarAluno(planificacaoCriarPlanificacao()))
        ->toBeFalse();
});
