<?php

use App\Http\Controllers\Tenant\DocumentosController;
use App\Services\Tenant\CertificadoService;
use App\Services\Tenant\DeclaracaoComNotaService;
use App\Services\Tenant\DeclaracaoSemNotaService;

it('injects the document services', function () {
    $declaracaoService = Mockery::mock(DeclaracaoSemNotaService::class);
    $declaracaoComNotaService = Mockery::mock(DeclaracaoComNotaService::class);
    $certificadoService = Mockery::mock(CertificadoService::class);

    $controller = new DocumentosController(
        $declaracaoService,
        $declaracaoComNotaService,
        $certificadoService,
    );

    $reflection = new ReflectionClass($controller);

    $declaracaoProp = $reflection->getProperty('declaracaoService');
    $declaracaoComNotaProp = $reflection->getProperty('declaracaoComNotaService');
    $certificadoProp = $reflection->getProperty('certificadoService');

    expect($controller)->toBeInstanceOf(DocumentosController::class)
        ->and($declaracaoProp->getValue($controller))->toBe($declaracaoService)
        ->and($declaracaoComNotaProp->getValue($controller))->toBe($declaracaoComNotaService)
        ->and($certificadoProp->getValue($controller))->toBe($certificadoService);
});
