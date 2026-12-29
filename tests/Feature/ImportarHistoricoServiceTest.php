<?php

use App\Models\Tenant\ImportBatch;
use App\Models\Tenant\ImportBatchAluno;
use App\Models\Tenant\ImportRow;
use App\Services\Tenant\Historico\ImportarHistoricoService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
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
        '2026_06_01_125720_create_inscricoes_table.php',
        '2026_08_01_072923_add_ano_lectivo_id_to_turma_aluno_table.php',
        '2026_10_08_090617_add_soft_deletes_to_user_tables.php',
        '2026_09_08_140000_remove_local_curso_foreign_key_from_instituicao_curso.php',
        '2026_09_16_000002_remove_local_ano_lectivo_foreign_keys.php',
        '2026_09_16_000003_drop_local_ano_lectivos_table.php',
        '2026_06_01_125810_create_notas_table.php',
        '2026_12_24_143126_create_import_batches_table.php',
        '2026_12_24_143127_create_import_batch_alunos_table.php',
        '2026_12_24_143128_create_import_rows_table.php',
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

    foreach ([
        '2026_09_16_000001_create_central_ano_lectivos_table.php',
        '2026_09_08_125645_create_cursos_table.php',
        '2026_09_08_150000_add_soft_deletes_to_cursos_table.php',
        '2026_09_16_000004_add_ano_inicio_to_central_ano_lectivos_table.php',
        '2026_09_16_081631_create_disciplinas_table.php',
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

/**
 * Cria um lote mínimo e uma linha associada.
 */
function criarContextoImportacao(array $batchOverrides = []): array
{
    $turmaId = (string) Str::uuid();
    $anoLectivoId = (string) Str::uuid();

    $batch = ImportBatch::create(array_merge([
        'id' => (string) Str::uuid(),
        'tenant_id' => null,
        'user_id' => null,
        'ficheiro_nome' => 'pauta-teste.xlsx',
        'ficheiro_hash' => hash('sha256', 'pauta-teste'),
        'turma_id' => $turmaId,
        'ano_lectivo_id' => $anoLectivoId,
        'modo' => 'PAUTA_FINAL',
        'estado' => 'PREVIA',
        'contadores' => [
            'alunos_resolvidos' => 0,
            'alunos_pendentes' => 1,
            'linhas_criadas' => 1,
            'disciplinas_processadas' => 1,
            'disciplinas_nao_resolvidas' => [],
        ],
    ], $batchOverrides));

    $batchAluno = ImportBatchAluno::create([
        'id' => (string) Str::uuid(),
        'import_batch_id' => $batch->id,
        'nome_original' => 'Aluno de Teste',
        'estado_resolucao' => 'PENDENTE',
        'motivos_json' => [
            'MATRICULA_NAO_ENCONTRADA_NA_TURMA_E_ANO',
        ],
    ]);

    $row = ImportRow::create([
        'id' => (string) Str::uuid(),
        'import_batch_id' => $batch->id,
        'import_batch_aluno_id' => $batchAluno->id,
        'folha_origem' => 'FINAL',
        'linha_origem' => 10,
        'disciplina_lida' => 'Matemática',
        'disciplina_estado' => 'PENDENTE',
        'estado' => 'ERRO',
        'motivos_json' => [
            'MATRICULA_NAO_ENCONTRADA_NA_TURMA_E_ANO',
            'DISCIPLINA_NAO_RESOLVIDA',
        ],
        'dados_origem_json' => [
            'disciplina_chave' => 'matematica',
        ],
    ]);

    return [$batch, $batchAluno, $row];
}

it('rejeita uma matrícula inexistente sem alterar os dados da importação', function (): void {
    [$batch, $batchAluno, $row] = criarContextoImportacao();

    $alunoId = (string) Str::uuid();
    $turmaAlunoId = (string) Str::uuid();

    expect(fn () => app(ImportarHistoricoService::class)->resolverLinha(
        $row,
        [
            'aluno_id' => $alunoId,
            'turma_aluno_id' => $turmaAlunoId,
        ]
    ))->toThrow(ValidationException::class);

    expect($batchAluno->fresh()->estado_resolucao)
        ->toBe('PENDENTE')
        ->and($batchAluno->fresh()->aluno_id)
        ->toBeNull()
        ->and($row->fresh()->estado)
        ->toBe('ERRO')
        ->and($row->fresh()->disciplina_estado)
        ->toBe('PENDENTE')
        ->and($batch->fresh()->estado)
        ->toBe('PREVIA');
});

it('impede resolver linhas de um lote confirmado', function (): void {
    [, , $row] = criarContextoImportacao([
        'estado' => 'CONFIRMADO',
    ]);

    expect(fn () => app(ImportarHistoricoService::class)->resolverLinha(
        $row,
        [
            'aluno_id' => (string) Str::uuid(),
            'turma_aluno_id' => (string) Str::uuid(),
        ]
    ))->toThrow(RuntimeException::class);

    expect($row->fresh()->estado)->toBe('ERRO')
        ->and($row->fresh()->disciplina_estado)->toBe('PENDENTE');
});


it('aceita apenas a classificação de consolidação anual detalhada', function (): void {
    $service = app(ImportarHistoricoService::class);
    $reflection = new ReflectionClass($service);
    $method = $reflection->getMethod('validarPauta');

    $disciplinas = $reflection->getConstant('DISCIPLINAS');

    $pauta = [
        'folha_origem' => 'P.FINAL',
        'classificacao_folha' => 'CONSOLIDACAO_ANUAL_DETALHADA',
        'alunos' => [
            [
                'linha_origem' => 18,
                'disciplinas' => [],
            ],
        ],
        'disciplinas' => array_fill_keys($disciplinas, []),
    ];

    expect(fn () => $method->invoke($service, $pauta))
        ->not->toThrow(Throwable::class);
});

it('rejeita classificações históricas que não sejam anuais detalhadas', function (): void {
    $service = app(ImportarHistoricoService::class);
    $reflection = new ReflectionClass($service);
    $method = $reflection->getMethod('validarPauta');

    $classificacoesInvalidas = [
        'CONSOLIDACAO_ANUAL_GERAL',
        'CONSOLIDACAO_TRIMESTRAL',
        'FOLHA_INDIVIDUAL',
        'FOLHA_ORIGEM',
        'INDETERMINADA',
        'CLASSIFICACAO_DESCONHECIDA',
        null,
    ];

    foreach ($classificacoesInvalidas as $classificacao) {
        $pauta = [
            'folha_origem' => 'P.FINAL',
            'classificacao_folha' => $classificacao,
            'alunos' => [],
            'disciplinas' => [],
        ];

        expect(fn () => $method->invoke($service, $pauta))
            ->toThrow(
                RuntimeException::class,
                'A importação histórica exige uma consolidação anual detalhada.'
            );
    }
});

it('rejeita uma pauta sem classificação estrutural', function (): void {
    $service = app(ImportarHistoricoService::class);
    $reflection = new ReflectionClass($service);
    $method = $reflection->getMethod('validarPauta');

    $pauta = [
        'folha_origem' => 'FINAL',
        'alunos' => [],
        'disciplinas' => [],
    ];

    expect(fn () => $method->invoke($service, $pauta))
        ->toThrow(
            RuntimeException::class,
            'A importação histórica exige uma consolidação anual detalhada.'
        );
});
