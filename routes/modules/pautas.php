<?php

use App\Http\Controllers\Tenant\ExportarMiniPautaController;
use App\Http\Controllers\Tenant\ExportarPautaController;
use App\Http\Controllers\Tenant\SolicitacaoEdicaoPautaController;
use App\Http\Controllers\Tenant\SubmeterPautaDirectorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pautas
|--------------------------------------------------------------------------
|
| Rotas para gerenciar e visualizar pautas de turmas e solicitações de edição.
|
*/

/**
 * Exporta a mini-pauta de uma disciplina de uma turma.
 */
// 2FA de notas desativado temporariamente; middleware preservado para reativação.
Route::get('instituicoes/{instituicao}/cursos-tutelados/{cursoTutelado}/classes/{cursoClasse}/turnos/{cursoClasseTurno}/turmas/{turma}/disciplinas/{classeTurnoDisciplina}/mini-pauta/excel', [ExportarMiniPautaController::class, 'exportarDisciplina'])
    // ->middleware('notes.two-factor:discipline')
    ->name('exportar.mini-pauta.disciplina');

/**
 * Exporta a pauta de uma turma específica curso.
 */
// 2FA de notas desativado temporariamente; middleware preservado para reativação.
Route::get('pautas/cursos/{cursoTutelado}/turmas/{turma}/exportar-pauta/excel', [ExportarPautaController::class, 'exportarExcel'])
    // ->middleware('notes.two-factor:pauta')
    ->name('exportar.pauta');

/**
 * Mostra a lista de solicitações de edição de pautas.
 */
Route::get('pautas/solicitacoes', [SolicitacaoEdicaoPautaController::class, 'index'])
    ->name('pautas.solicitacoes.index');

/**
 * Salva
 */
Route::post('pautas/solicitar-edicao', [SolicitacaoEdicaoPautaController::class, 'store'])
    ->name('pautas.solicitar-edicao');

Route::post('pautas/solicitacoes/{solicitacao}/decidir', [SolicitacaoEdicaoPautaController::class, 'decidir'])
    ->name('pautas.solicitacoes.decidir');

    Route::post('pautas/{turma}/submeter-director', [SubmeterPautaDirectorController::class, 'store'])
    ->name('pautas.submeter-director');
