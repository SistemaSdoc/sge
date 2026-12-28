<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\Pap\BancaJuriPapController;
use App\Http\Controllers\Tenant\Pap\DefesaPapController;
use App\Http\Controllers\Tenant\Pap\ElementoGrupoPapController;
use App\Http\Controllers\Tenant\Pap\GrupoPapController;
use App\Http\Controllers\Tenant\Pap\GrupoPapDocumentosController;
use App\Http\Controllers\Tenant\Pap\GrupoPapHistoricoController;
use App\Http\Controllers\Tenant\Pap\TemaPapController;
use App\Http\Controllers\Tenant\Pap\Trabalho\TrabalhoPapController;
use Illuminate\Support\Facades\Route;

Route::get('pap/grupos/{grupoPap}', [GrupoPapController::class, 'show'])
    ->name('instituicoes.cursos-tutelados.classes.turnos.turmas.pap.show');

Route::prefix('pap/grupos/{grupoPap}')
    ->name('pap.grupos.')
    ->group(function (): void {
        Route::get('/tema', [TemaPapController::class, 'index'])
            ->name('tema');

        Route::get('/integrantes', [ElementoGrupoPapController::class, 'index'])
            ->name('integrantes');

        Route::get('/banca', [BancaJuriPapController::class, 'index'])
            ->name('banca');

        Route::get('/defesa', [DefesaPapController::class, 'index'])
            ->name('defesa');

        Route::get('/documentos', GrupoPapDocumentosController::class)
            ->name('documentos');

        Route::get('/documentos/{documento}/download', [GrupoPapDocumentosController::class, 'download'])
            ->name('documentos.download');

        Route::get('/documentos/{documento}/visualizar', [GrupoPapDocumentosController::class, 'visualizar'])
            ->name('documentos.visualizar');

        Route::get('/historico', GrupoPapHistoricoController::class)
            ->name('historico');

        Route::get('/trabalho', [TrabalhoPapController::class, 'show'])
            ->name('trabalho');
    });
