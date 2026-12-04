<?php

use App\Actions\Tenant\SolicitacaoDocumento\EmitirSolicitacaoDocumento;
use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Models\Tenant\Turma;
use App\Services\Tenant\CertificadoService;
use App\Services\Tenant\DeclaracaoComNotaService;
use App\Services\Tenant\DeclaracaoSemNotaService;
use App\Services\Tenant\DocumentoPdfService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function createEmissionContextTenantSchema(): void
{
    $schema = Schema::connection('tenant');
    $schema->create('instituicoes', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('nome');
        $table->string('sigla')->nullable();
        $table->string('tipo');
        $table->string('provincia')->nullable();
        $table->timestamp('deleted_at')->nullable();
        $table->timestamps();
    });
    $schema->create('alunos', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('inscricao_id')->nullable();
        $table->uuid('user_id')->nullable();
        $table->uuid('instituicao_id')->nullable();
        $table->string('matricula')->nullable();
        $table->string('numero_processo')->nullable();
        $table->string('situacao')->nullable();
        $table->timestamp('deleted_at')->nullable();
        $table->timestamps();
    });
    $schema->create('classes', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('nome');
    });
    $schema->create('curso_classe', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('classe_id');
    });
    $schema->create('curso_classe_turno', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('curso_classe_id');
    });
    $schema->create('turmas', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('curso_classe_turno_id');
        $table->string('nome');
        $table->timestamps();
    });
    $schema->create('turma_aluno', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('turma_id');
        $table->uuid('aluno_id');
        $table->timestamps();
    });
    $schema->create('solicitacoes_documentos', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('aluno_id')->nullable();
        $table->uuid('turma_id')->nullable();
        $table->uuid('classe_id')->nullable();
        $table->uuid('instituicao_origem_id')->nullable();
        $table->uuid('instituicao_tutora_id')->nullable();
        $table->uuid('instituicao_emissora_id')->nullable();
        $table->string('tenant_tutor_id')->nullable();
        $table->string('tenant_origem_id')->nullable();
        $table->string('solicitacao_origem_id')->nullable();
        $table->string('solicitacao_tutora_id')->nullable();
        $table->string('tipo_documento');
        $table->text('motivo');
        $table->string('status');
        $table->timestamps();
    });
}

beforeEach(function (): void {
    $this->tenant = Tenant::create([
        'id' => (string) Str::uuid(),
        'status' => 'active',
    ]);

    $databasePath = database_path($this->tenant->database()->getName());
    File::put($databasePath, '');
    tenancy()->initialize($this->tenant);
    createEmissionContextTenantSchema();
});

afterEach(function (): void {
    tenancy()->end();
    File::delete(database_path($this->tenant->database()->getName()));

    if (isset($this->tenantOrigem)) {
        File::delete(database_path($this->tenantOrigem->database()->getName()));
    }
});

it('uses the requested class turma and tutor institution when generating a tutored declaration', function () {
    $now = now();
    $colegioId = (string) Str::uuid();
    $institutoId = (string) Str::uuid();
    $alunoId = (string) Str::uuid();
    $classeSolicitadaId = (string) Str::uuid();
    $classeActualId = (string) Str::uuid();
    $cursoClasseSolicitadaId = (string) Str::uuid();
    $cursoClasseActualId = (string) Str::uuid();
    $turnoSolicitadoId = (string) Str::uuid();
    $turnoActualId = (string) Str::uuid();
    $turmaSolicitadaId = (string) Str::uuid();
    $turmaActualId = (string) Str::uuid();
    $solicitacaoId = (string) Str::uuid();

    DB::connection('tenant')->table('instituicoes')->insert([
        [
            'id' => $colegioId,
            'nome' => 'Colégio de Origem',
            'sigla' => 'CO',
            'tipo' => 'colegio',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => $institutoId,
            'nome' => 'Instituto Tutor',
            'sigla' => 'IT',
            'tipo' => 'instituto',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);
    DB::connection('tenant')->table('alunos')->insert([
        'id' => $alunoId,
        'instituicao_id' => $colegioId,
        'situacao' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::connection('tenant')->table('classes')->insert([
        ['id' => $classeSolicitadaId, 'nome' => '10.ª Classe'],
        ['id' => $classeActualId, 'nome' => '11.ª Classe'],
    ]);
    DB::connection('tenant')->table('curso_classe')->insert([
        ['id' => $cursoClasseSolicitadaId, 'classe_id' => $classeSolicitadaId],
        ['id' => $cursoClasseActualId, 'classe_id' => $classeActualId],
    ]);
    DB::connection('tenant')->table('curso_classe_turno')->insert([
        ['id' => $turnoSolicitadoId, 'curso_classe_id' => $cursoClasseSolicitadaId],
        ['id' => $turnoActualId, 'curso_classe_id' => $cursoClasseActualId],
    ]);
    DB::connection('tenant')->table('turmas')->insert([
        [
            'id' => $turmaSolicitadaId,
            'curso_classe_turno_id' => $turnoSolicitadoId,
            'nome' => 'Turma 10',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => $turmaActualId,
            'curso_classe_turno_id' => $turnoActualId,
            'nome' => 'Turma 11',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);
    DB::connection('tenant')->table('turma_aluno')->insert([
        [
            'id' => (string) Str::uuid(),
            'turma_id' => $turmaSolicitadaId,
            'aluno_id' => $alunoId,
            'created_at' => $now->copy()->subYear(),
            'updated_at' => $now->copy()->subYear(),
        ],
        [
            'id' => (string) Str::uuid(),
            'turma_id' => $turmaActualId,
            'aluno_id' => $alunoId,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);
    DB::connection('tenant')->table('solicitacoes_documentos')->insert([
        'id' => $solicitacaoId,
        'aluno_id' => $alunoId,
        'turma_id' => $turmaActualId,
        'classe_id' => $classeSolicitadaId,
        'instituicao_origem_id' => $colegioId,
        'instituicao_tutora_id' => $institutoId,
        'instituicao_emissora_id' => $institutoId,
        'tipo_documento' => 'declaracao_com_notas',
        'motivo' => 'Declaração de classe concluída',
        'status' => 'pago',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $solicitacao = SolicitacaoDocumento::query()->findOrFail($solicitacaoId);
    $pdfService = new class(new DeclaracaoSemNotaService, new DeclaracaoComNotaService, new CertificadoService) extends DocumentoPdfService
    {
        public ?Turma $turmaRecebida = null;

        public ?array $instituicaoEmissoraRecebida = null;

        public function gerar(
            Aluno $aluno,
            Turma $turma,
            string $tipo,
            ?string $efeito = null,
            ?array $instituicaoEmissora = null,
            ?string $urlVerificacao = null,
        ): string {
            $this->turmaRecebida = $turma;
            $this->instituicaoEmissoraRecebida = $instituicaoEmissora;

            return '%PDF-1.7 teste';
        }
    };

    $emissao = new EmitirSolicitacaoDocumento($pdfService);

    $pdf = $emissao->gerarPdf($solicitacao);

    expect($pdf)->toBe('%PDF-1.7 teste')
        ->and($pdfService->turmaRecebida?->getKey())->toBe($turmaSolicitadaId)
        ->and($pdfService->instituicaoEmissoraRecebida)->toMatchArray([
            'nome' => 'Instituto Tutor',
            'sigla' => 'IT',
            'tipo' => 'instituto',
        ]);
});

it('uses the original requested class and tutor institution for a mirrored request', function () {
    $now = now();
    $this->tenantOrigem = Tenant::create([
        'id' => (string) Str::uuid(),
        'status' => 'active',
    ]);

    File::put(database_path($this->tenantOrigem->database()->getName()), '');
    $this->tenantOrigem->runSafely(createEmissionContextTenantSchema(...));

    $colegioId = (string) Str::uuid();
    $institutoId = (string) Str::uuid();
    $alunoId = (string) Str::uuid();
    $classeSolicitadaId = (string) Str::uuid();
    $classeActualId = (string) Str::uuid();
    $cursoClasseSolicitadaId = (string) Str::uuid();
    $cursoClasseActualId = (string) Str::uuid();
    $turnoSolicitadoId = (string) Str::uuid();
    $turnoActualId = (string) Str::uuid();
    $turmaSolicitadaId = (string) Str::uuid();
    $turmaActualId = (string) Str::uuid();
    $solicitacaoOrigemId = (string) Str::uuid();
    $solicitacaoTutoraId = (string) Str::uuid();

    $this->tenantOrigem->runSafely(function () use (
        $now,
        $colegioId,
        $institutoId,
        $alunoId,
        $classeSolicitadaId,
        $classeActualId,
        $cursoClasseSolicitadaId,
        $cursoClasseActualId,
        $turnoSolicitadoId,
        $turnoActualId,
        $turmaSolicitadaId,
        $turmaActualId,
        $solicitacaoOrigemId,
        $solicitacaoTutoraId,
    ): void {
        DB::connection('tenant')->table('instituicoes')->insert([
            'id' => $colegioId,
            'nome' => 'Colégio de Origem',
            'sigla' => 'CO',
            'tipo' => 'colegio',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::connection('tenant')->table('alunos')->insert([
            'id' => $alunoId,
            'instituicao_id' => $colegioId,
            'situacao' => 'activo',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::connection('tenant')->table('classes')->insert([
            ['id' => $classeSolicitadaId, 'nome' => '10.ª Classe'],
            ['id' => $classeActualId, 'nome' => '11.ª Classe'],
        ]);
        DB::connection('tenant')->table('curso_classe')->insert([
            ['id' => $cursoClasseSolicitadaId, 'classe_id' => $classeSolicitadaId],
            ['id' => $cursoClasseActualId, 'classe_id' => $classeActualId],
        ]);
        DB::connection('tenant')->table('curso_classe_turno')->insert([
            ['id' => $turnoSolicitadoId, 'curso_classe_id' => $cursoClasseSolicitadaId],
            ['id' => $turnoActualId, 'curso_classe_id' => $cursoClasseActualId],
        ]);
        DB::connection('tenant')->table('turmas')->insert([
            [
                'id' => $turmaSolicitadaId,
                'curso_classe_turno_id' => $turnoSolicitadoId,
                'nome' => 'Turma 10',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $turmaActualId,
                'curso_classe_turno_id' => $turnoActualId,
                'nome' => 'Turma 11',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
        DB::connection('tenant')->table('turma_aluno')->insert([
            [
                'id' => (string) Str::uuid(),
                'turma_id' => $turmaSolicitadaId,
                'aluno_id' => $alunoId,
                'created_at' => $now->copy()->subYear(),
                'updated_at' => $now->copy()->subYear(),
            ],
            [
                'id' => (string) Str::uuid(),
                'turma_id' => $turmaActualId,
                'aluno_id' => $alunoId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
        DB::connection('tenant')->table('solicitacoes_documentos')->insert([
            'id' => $solicitacaoOrigemId,
            'aluno_id' => $alunoId,
            'turma_id' => $turmaActualId,
            'classe_id' => $classeSolicitadaId,
            'instituicao_origem_id' => $colegioId,
            'instituicao_tutora_id' => $institutoId,
            'instituicao_emissora_id' => $institutoId,
            'tenant_tutor_id' => $this->tenant->id,
            'solicitacao_tutora_id' => $solicitacaoTutoraId,
            'tipo_documento' => 'declaracao_com_notas',
            'motivo' => 'Declaração de classe concluída',
            'status' => 'pago',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    });

    DB::connection('tenant')->table('instituicoes')->insert([
        'id' => $institutoId,
        'nome' => 'Instituto Tutor',
        'sigla' => 'IT',
        'tipo' => 'instituto',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::connection('tenant')->table('solicitacoes_documentos')->insert([
        'id' => $solicitacaoTutoraId,
        'instituicao_tutora_id' => $institutoId,
        'instituicao_emissora_id' => $institutoId,
        'tenant_tutor_id' => $this->tenant->id,
        'tenant_origem_id' => $this->tenantOrigem->id,
        'solicitacao_origem_id' => $solicitacaoOrigemId,
        'tipo_documento' => 'declaracao_com_notas',
        'motivo' => 'Documento encaminhado pelo colégio',
        'status' => 'pago',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $solicitacao = SolicitacaoDocumento::query()->findOrFail($solicitacaoTutoraId);
    $pdfService = new class(new DeclaracaoSemNotaService, new DeclaracaoComNotaService, new CertificadoService) extends DocumentoPdfService
    {
        public ?Turma $turmaRecebida = null;

        public ?array $instituicaoEmissoraRecebida = null;

        public function gerar(
            Aluno $aluno,
            Turma $turma,
            string $tipo,
            ?string $efeito = null,
            ?array $instituicaoEmissora = null,
            ?string $urlVerificacao = null,
        ): string {
            $this->turmaRecebida = $turma;
            $this->instituicaoEmissoraRecebida = $instituicaoEmissora;

            return '%PDF-1.7 teste';
        }
    };

    $emissao = new EmitirSolicitacaoDocumento($pdfService);

    $pdf = $emissao->gerarPdf($solicitacao);

    expect($pdf)->toBe('%PDF-1.7 teste')
        ->and($pdfService->turmaRecebida?->getKey())->toBe($turmaSolicitadaId)
        ->and($pdfService->instituicaoEmissoraRecebida)->toMatchArray([
            'nome' => 'Instituto Tutor',
            'sigla' => 'IT',
            'tipo' => 'instituto',
        ]);
});
