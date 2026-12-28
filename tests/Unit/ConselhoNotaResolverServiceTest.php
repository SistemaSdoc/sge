<?php

use App\Models\Tenant\Nota;
use App\Models\Tenant\TurmaAluno;
use App\Services\Tenant\ConselhoNotaResolverService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config([
        'database.connections.conselho_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
    ]);

    DB::purge('conselho_test');
    DB::setDefaultConnection('conselho_test');

    $schema = Schema::connection('conselho_test');

    $schema->create('turma_aluno', function (Blueprint $table) {
        $table->string('id')->primary();
    });

    $schema->create('notas', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('turma_aluno_id');
        $table->string('turma_disciplina_professor_id');
        $table->unsignedTinyInteger('periodo');
        $table->decimal('mac', 5, 2)->nullable();
        $table->decimal('nota_prova_professor', 5, 2)->nullable();
        $table->decimal('nota_prova_trimestral', 5, 2)->nullable();
        $table->decimal('media_trimestral', 5, 2)->nullable();
        $table->decimal('media_final', 5, 2)->nullable();
        $table->integer('faltas')->default(0);
        $table->string('situacao_trimestral')->nullable();
        $table->string('situacao_anual')->nullable();
        $table->boolean('is_rascunho')->default(false);
    });

    $schema->create('conselho_nota_decisoes', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('nota_id');
        $table->string('campo');
        $table->unsignedBigInteger('sequencia');
        $table->json('valor_anterior')->nullable();
        $table->json('valor_aprovado')->nullable();
        $table->timestamp('created_at')->nullable();
    });

    DB::table('turma_aluno')->insert([
        'id' => 'aluno-1',
    ]);

    foreach ([1, 2, 3] as $periodo) {
        DB::table('notas')->insert([
            'id' => "nota-{$periodo}",
            'turma_aluno_id' => 'aluno-1',
            'turma_disciplina_professor_id' => 'disciplina-1',
            'periodo' => $periodo,
            'mac' => $periodo === 1 ? 9 : 12,
            'nota_prova_professor' => 12,
            'nota_prova_trimestral' => 15,
            'media_trimestral' => 12,
            'media_final' => 12,
            'faltas' => 0,
            'situacao_trimestral' => 'N/APTO',
            'situacao_anual' => $periodo === 3 ? 'APTO' : null,
            'is_rascunho' => false,
        ]);
    }
});

afterEach(function () {
    DB::setDefaultConnection('sqlite');
    DB::purge('conselho_test');
});

function resolverAlunoDeTeste(): TurmaAluno
{
    $aluno = TurmaAluno::query()->findOrFail('aluno-1');

    $notas = Nota::query()
        ->where('turma_aluno_id', 'aluno-1')
        ->orderBy('periodo')
        ->get();

    foreach ($notas as $nota) {
        $nota->setRelation('turmaDisciplinaProfessor', null);
    }

    return $aluno->setRelation('notas', $notas);
}

function inserirDecisaoDeTeste(
    string $id,
    string $notaId,
    int $sequencia,
    mixed $anterior,
    mixed $aprovado,
): void {
    DB::table('conselho_nota_decisoes')->insert([
        'id' => $id,
        'nota_id' => $notaId,
        'campo' => 'mac',
        'sequencia' => $sequencia,
        'valor_anterior' => json_encode(['valor' => $anterior]),
        'valor_aprovado' => json_encode(['valor' => $aprovado]),
    ]);
}

test('reconstrói decisões sequenciais e recalcula médias sem alterar notas originais', function () {
    inserirDecisaoDeTeste('decisao-1', 'nota-1', 1, 9, 12);
    inserirDecisaoDeTeste('decisao-2', 'nota-1', 2, 12, 15);

    $alunoOriginal = resolverAlunoDeTeste();

    $alunoOficial = app(ConselhoNotaResolverService::class)
        ->resolver($alunoOriginal);

    $notaOficial = $alunoOficial->notas->firstWhere('periodo', 1);

    expect($notaOficial->mac)->toBe(15.0)
        ->and($notaOficial->media_trimestral)->toBe(14.0)
        ->and($notaOficial->situacao_trimestral)->toBe('APTO')
        ->and($notaOficial->media_final)->toBe(13.3)
        ->and($notaOficial->situacao_anual)->toBeNull();

    expect((float) DB::table('notas')->where('id', 'nota-1')->value('mac'))
        ->toBe(9.0)
        ->and((float) DB::table('notas')->where('id', 'nota-1')->value('media_trimestral'))
        ->toBe(12.0)
        ->and((float) DB::table('notas')->where('id', 'nota-3')->value('media_final'))
        ->toBe(12.0);
});

test('rejeita uma sequência inconsistente no histórico', function () {
    inserirDecisaoDeTeste('decisao-2', 'nota-1', 2, 9, 15);

    expect(
        fn () => app(ConselhoNotaResolverService::class)
            ->resolver(resolverAlunoDeTeste())
    )->toThrow(ValidationException::class);
});
