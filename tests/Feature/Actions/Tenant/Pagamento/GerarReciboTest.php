<?php

use App\Actions\Tenant\Pagamento\GerarRecibo;
use App\Models\Central\Tenant;
use App\Models\Tenant\Pagamento;
use App\Services\Tenant\Recibos\ReciboPdfService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function createGerarReciboTenantSchema(): void
{
    $schema = Schema::connection('tenant');

    $schema->create('instituicoes', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('nome')->nullable();
        $table->string('tipo')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    $schema->create('pagamentos', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('instituicao_id');
        $table->uuid('aluno_id')->nullable();
        $table->uuid('registado_por')->nullable();
        $table->date('data_pagamento');
        $table->decimal('valor_total', 12, 2)->default(0);
        $table->string('metodo')->nullable();
        $table->string('referencia')->nullable();
        $table->text('observacoes')->nullable();
        $table->string('recibo_path')->nullable();
        $table->string('numero_recibo')->nullable();
        $table->timestamps();
        $table->softDeletes();
        $table->unique(['instituicao_id', 'numero_recibo'], 'pagamentos_instituicao_numero_recibo_unico');
    });
}

beforeEach(function (): void {
    $this->tenant = Tenant::create([
        'id' => (string) Str::uuid(),
        'status' => 'active',
    ]);

    File::put(database_path($this->tenant->database()->getName()), '');
    tenancy()->initialize($this->tenant);
    createGerarReciboTenantSchema();
});

afterEach(function (): void {
    tenancy()->end();

    if (isset($this->tenant)) {
        File::delete(database_path($this->tenant->database()->getName()));
    }
});

it('does not reuse the number of a soft-deleted payment receipt', function () {
    $instituicaoId = (string) Str::uuid();
    DB::connection('tenant')->table('instituicoes')->insert([
        'id' => $instituicaoId,
        'nome' => 'Colégio de teste',
        'tipo' => 'colegio',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $pagamentoAnterior = Pagamento::create([
        'instituicao_id' => $instituicaoId,
        'data_pagamento' => '2026-12-01',
        'valor_total' => 1000,
    ]);
    $pagamentoAnterior->forceFill(['numero_recibo' => 'REC-2026-000006'])->save();
    $pagamentoAnterior->delete();

    $novoPagamento = Pagamento::create([
        'instituicao_id' => $instituicaoId,
        'data_pagamento' => '2026-12-04',
        'valor_total' => 1000,
    ]);

    $reciboPdfService = Mockery::mock(ReciboPdfService::class);
    $reciboPdfService->shouldReceive('existe')->twice()->andReturnFalse();
    $reciboPdfService->shouldReceive('gerar')
        ->once()
        ->with($novoPagamento, 'REC-2026-000007')
        ->andReturn('recibos/teste.pdf');

    $gerarRecibo = new GerarRecibo($reciboPdfService);

    $gerarRecibo->handle($novoPagamento);

    expect($novoPagamento->fresh()->numero_recibo)->toBe('REC-2026-000007');
});
