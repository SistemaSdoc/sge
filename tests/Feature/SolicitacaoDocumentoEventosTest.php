<?php

use App\Models\Tenant\Instituicao;
use App\Models\Tenant\SolicitacaoDocumento;

beforeEach(fn () => prepareSolicitacaoDocumentoTestTenant($this));

afterEach(fn () => cleanupSolicitacaoDocumentoTestTenant($this));

it('records dated request, payment, and tutela transitions', function (): void {
    $instituicao = Instituicao::create([
        'nome' => 'Instituição de teste',
        'sigla' => 'IT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $dataSolicitacao = now()->subDays(3);
    $dataAprovacao = now()->subDays(2);
    $dataPagamento = now()->subDay();
    $dataEncaminhamento = now();

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Inscrição universitária',
        'status' => 'pendente',
        'estado_pagamento' => 'pendente',
        'data_solicitacao' => $dataSolicitacao,
    ]);

    $solicitacao->forceFill([
        'status' => 'aprovado',
        'data_aprovacao' => $dataAprovacao,
    ])->save();

    $solicitacao->forceFill([
        'estado_pagamento' => 'pago',
        'data_pagamento_confirmado' => $dataPagamento,
    ])->save();

    $solicitacao->forceFill([
        'estado_tutela' => 'solicitado',
        'data_encaminhamento' => $dataEncaminhamento,
    ])->save();

    $eventos = $solicitacao->eventos()->get();

    expect($eventos->map(fn ($evento): string => $evento->fluxo.':'.$evento->estado)->all())
        ->toBe([
            'solicitacao:pendente',
            'solicitacao:aprovado',
            'pagamento:pago',
            'tutela:solicitado',
        ])
        ->and($eventos[0]->ocorrido_em->toDateTimeString())->toBe($dataSolicitacao->toDateTimeString())
        ->and($eventos[1]->ocorrido_em->toDateTimeString())->toBe($dataAprovacao->toDateTimeString())
        ->and($eventos[2]->ocorrido_em->toDateTimeString())->toBe($dataPagamento->toDateTimeString())
        ->and($eventos[3]->ocorrido_em->toDateTimeString())->toBe($dataEncaminhamento->toDateTimeString());
});

it('records the reason when the tutela returns a request', function (): void {
    $instituicao = Instituicao::create([
        'nome' => 'Instituição de teste',
        'sigla' => 'IT',
        'tipo' => 'colegio',
        'status' => 1,
    ]);

    $solicitacao = SolicitacaoDocumento::create([
        'instituicao_origem_id' => $instituicao->id,
        'instituicao_tutora_id' => $instituicao->id,
        'instituicao_emissora_id' => $instituicao->id,
        'tipo_documento' => 'certificado',
        'motivo' => 'Inscrição universitária',
        'status' => 'pendente',
        'data_solicitacao' => now()->subDay(),
    ]);

    $solicitacao->forceFill([
        'estado_tutela' => 'devolvido',
        'motivo_devolucao_tutela' => 'Falta a pauta final.',
    ])->save();

    $evento = $solicitacao->eventos()
        ->where('fluxo', 'tutela')
        ->where('estado', 'devolvido')
        ->latest('created_at')
        ->firstOrFail();

    expect($evento->fluxo)->toBe('tutela')
        ->and($evento->estado)->toBe('devolvido')
        ->and($evento->motivo)->toBe('Falta a pauta final.');
});
