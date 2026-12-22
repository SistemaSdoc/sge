<?php

use App\Enums\TemaPapStatus;
use App\Enums\TrabalhoPapStatus;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\HistoricoAprovacaoPap;
use App\Models\Tenant\TrabalhoPap;
use App\Models\Tenant\TrabalhoPapFeedback;
use App\Models\Tenant\TrabalhoPapVersao;
use Illuminate\Http\Request;
use Tests\TestCase;

uses(TestCase::class);

test('shares every theme status with its canonical value and label', function (): void {
    expect(TemaPapStatus::options())->toBe([
        'rascunho' => ['value' => 'rascunho', 'label' => 'Rascunho'],
        'submetido' => ['value' => 'submetido', 'label' => 'Em análise — Tutor'],
        'pendente' => ['value' => 'pendente', 'label' => 'Em análise — Coordenação'],
        'aprovado' => ['value' => 'aprovado', 'label' => 'Aprovado'],
        'reprovado' => ['value' => 'reprovado', 'label' => 'Reprovado'],
        'melhoria_solicitada' => ['value' => 'melhoria-solicitada', 'label' => 'Correção solicitada'],
        'melhoria_solicitada_tutor' => ['value' => 'melhoria-solicitada-tutor', 'label' => 'Correção solicitada — Tutor'],
        'melhoria_solicitada_coordenacao' => ['value' => 'melhoria-solicitada-coordenacao', 'label' => 'Correção solicitada — Coordenação'],
        'arquivado' => ['value' => 'arquivado', 'label' => 'Arquivado'],
    ]);
});

test('labels resubmitted theme history distinctly', function (): void {
    expect(TemaPapStatus::options(historical: true)['submetido']['label'])
        ->toBe('Reenviado');
});

test('shares canonical PAP status options with Inertia pages', function (): void {
    $shared = app(HandleInertiaRequests::class)->share(Request::create('/'));
    $statuses = $shared['papStatuses']();

    expect($statuses)->toBe([
        'tema' => TemaPapStatus::options(),
        'temaHistorico' => TemaPapStatus::options(historical: true),
        'trabalho' => TrabalhoPapStatus::options(),
    ]);
});

test('shares every work status with its canonical value and label', function (): void {
    expect(TrabalhoPapStatus::options())->toBe([
        'pendente_entrega' => ['value' => 'pendente_entrega', 'label' => 'Aguarda entrega'],
        'em_analise_tutor' => ['value' => 'em_analise_tutor', 'label' => 'Em análise — Tutor'],
        'correcao_tutor' => ['value' => 'correcao_tutor', 'label' => 'Correção solicitada — Tutor'],
        'em_analise_coordenacao' => ['value' => 'em_analise_coordenacao', 'label' => 'Em análise — Coordenação'],
        'correcao_coordenacao' => ['value' => 'correcao_coordenacao', 'label' => 'Correção solicitada — Coordenação'],
        'aprovado' => ['value' => 'aprovado', 'label' => 'Aprovado'],
        'reprovado' => ['value' => 'reprovado', 'label' => 'Reprovado'],
    ]);
});

test('casts persisted PAP states to their backed enums', function (): void {
    $grupoPap = (new GrupoPap)->setRawAttributes([
        'status_aprovacao' => 'aprovado',
    ]);
    $historico = (new HistoricoAprovacaoPap)->setRawAttributes([
        'estado_anterior' => 'submetido',
        'estado_novo' => 'aprovado',
    ]);
    $trabalho = (new TrabalhoPap)->setRawAttributes([
        'status' => 'em_analise_tutor',
    ]);
    $feedback = (new TrabalhoPapFeedback)->setRawAttributes([
        'estado_anterior' => 'correcao_tutor',
        'estado_novo' => 'em_analise_tutor',
    ]);
    $versao = (new TrabalhoPapVersao)->setRawAttributes([
        'status_quando_submetido' => 'em_analise_tutor',
    ]);

    expect($grupoPap->status_aprovacao)->toBe(TemaPapStatus::APROVADO)
        ->and($historico->estado_anterior)->toBe(TemaPapStatus::SUBMETIDO)
        ->and($historico->estado_novo)->toBe(TemaPapStatus::APROVADO)
        ->and($trabalho->status)->toBe(TrabalhoPapStatus::EM_ANALISE_TUTOR)
        ->and($feedback->estado_anterior)->toBe(TrabalhoPapStatus::CORRECAO_TUTOR)
        ->and($feedback->estado_novo)->toBe(TrabalhoPapStatus::EM_ANALISE_TUTOR)
        ->and($versao->status_quando_submetido)->toBe(TrabalhoPapStatus::EM_ANALISE_TUTOR);
});
