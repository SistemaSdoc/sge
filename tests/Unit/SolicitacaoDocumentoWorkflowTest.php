<?php

use App\Models\Tenant\SolicitacaoDocumento;
use Tests\TestCase;

uses(TestCase::class);

it('keeps certificate approval and payment independent until both are complete', function (): void {
    $solicitacao = new SolicitacaoDocumento([
        'tipo_documento' => 'certificado',
        'instituicao_origem_id' => 'colegio-id',
        'instituicao_tutora_id' => 'instituto-id',
        'status' => SolicitacaoDocumento::STATUS_PENDENTE,
        'estado_pagamento' => 'pendente',
    ]);

    expect($solicitacao->fluxo_status)->toBe('pendente');

    $solicitacao->estado_pagamento = 'pago';

    expect($solicitacao->fluxo_status)->toBe('pago');

    $solicitacao->estado_pagamento = 'pendente';
    $solicitacao->data_aprovacao = now();
    $solicitacao->status = SolicitacaoDocumento::STATUS_APROVADO;

    expect($solicitacao->fluxo_status)->toBe('aprovado');

    $solicitacao->estado_pagamento = 'pago';

    expect($solicitacao->fluxo_status)->toBe('pronto_tutela');
});

it('shows an approved declaration as paid after payment is confirmed', function (): void {
    $solicitacao = new SolicitacaoDocumento([
        'tipo_documento' => 'declaracao_com_notas',
        'status' => SolicitacaoDocumento::STATUS_APROVADO,
        'estado_pagamento' => 'pago',
        'data_aprovacao' => now(),
    ]);

    expect($solicitacao->fluxo_status)->toBe(SolicitacaoDocumento::STATUS_PAGO);
});

it('requires approval and payment before a document is ready for treatment', function (): void {
    $solicitacao = new SolicitacaoDocumento([
        'tipo_documento' => 'declaracao_com_notas',
        'status' => SolicitacaoDocumento::STATUS_APROVADO,
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pendente',
    ]);

    expect($solicitacao->emitidoPelaTutela())->toBeTrue()
        ->and($solicitacao->prontoParaTratamento())->toBeFalse();

    $solicitacao->estado_pagamento = 'pago';

    expect($solicitacao->prontoParaTratamento())->toBeTrue()
        ->and($solicitacao->fluxo_status)->toBe(SolicitacaoDocumento::STATUS_PAGO);
});

it('routes a paid declaration with notes through the external tutela workflow', function (): void {
    $solicitacao = new SolicitacaoDocumento([
        'tipo_documento' => 'declaracao_com_notas',
        'instituicao_origem_id' => 'colegio-id',
        'instituicao_tutora_id' => 'instituto-id',
        'status' => SolicitacaoDocumento::STATUS_APROVADO,
        'data_aprovacao' => now(),
        'estado_pagamento' => 'pago',
    ]);

    expect($solicitacao->fluxo_status)->toBe('pronto_tutela');
});

it('loads a related course without querying the missing deleted-at column', function (): void {
    $query = (new SolicitacaoDocumento)->curso()->getQuery()->toSql();

    expect($query)->not->toContain('deleted_at');
});
