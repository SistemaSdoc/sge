<?php

namespace App\Services\Tenant\SolicitacaoDocumento;

use App\Enums\TutelaStatus;
use App\Jobs\Tenant\SolicitacaoDocumento\SincronizarEstadoCertificado;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\SolicitacaoDocumento;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnviarCertificadoParaTutela
{
    public function handle(SolicitacaoDocumento $solicitacao, bool $required = true): bool
    {
        if (! $solicitacao->emitidoPelaTutela()) {
            throw ValidationException::withMessages([
                'solicitacao' => 'Só é possível encaminhar documentos emitidos pela tutela.',
            ]);
        }

        if (! $solicitacao->prontoParaTratamento()) {
            throw ValidationException::withMessages([
                'solicitacao' => 'O documento só pode ser encaminhado depois de aprovado e pago no colégio.',
            ]);
        }

        $tenantOrigemId = (string) tenancy()->tenant?->getTenantKey();

        if (blank($tenantOrigemId)) {
            throw ValidationException::withMessages([
                'solicitacao' => 'Não foi possível identificar o tenant de origem do pedido.',
            ]);
        }

        if (
            $solicitacao->data_encaminhamento
            && $solicitacao->solicitacao_tutora_id
            && $solicitacao->estado_tutela !== 'devolvido'
        ) {
            $tenantTutorId = (string) $solicitacao->tenant_tutor_id;
            $tenantTutor = Tenant::query()->findOrFail($tenantTutorId);

            $tenantTutor->runSafely(function () use ($solicitacao, $tenantOrigemId): void {
                DB::connection('tenant')->transaction(function () use ($solicitacao, $tenantOrigemId): void {
                    $pedidoTutora = SolicitacaoDocumento::query()
                        ->where('tenant_origem_id', $tenantOrigemId)
                        ->where('solicitacao_origem_id', $solicitacao->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();
                    $atributos = [
                        // O id da classe pertence à base de dados do colégio; no instituto não existe (FK).
                        // A emissão lê a classe no pedido original, no tenant de origem (solicitacao_origem_id).
                        'classe_id' => null,
                        'tipo_documento' => $solicitacao->tipo_documento,
                        'estado_pagamento' => 'pago',
                        'data_aprovacao' => $solicitacao->data_aprovacao,
                        'data_pagamento_confirmado' => $solicitacao->data_pagamento_confirmado,
                    ];

                    if (! in_array($pedidoTutora->status, [
                        SolicitacaoDocumento::STATUS_ENTREGUE,
                        SolicitacaoDocumento::STATUS_REJEITADO,
                    ], true)) {
                        $atributos['status'] = SolicitacaoDocumento::STATUS_PAGO;
                    }

                    $pedidoTutora->forceFill($atributos)->save();
                });
            });

            return false;
        }

        $sharedQuery = CursoTuteladoShared::query()
            ->where('tenant_tutelado_id', $tenantOrigemId)
            ->where('curso_id', $solicitacao->curso_id)
            ->where('status', TutelaStatus::ACTIVO);

        if ($solicitacao->curso_tutelado_shared_id) {
            $sharedQuery->whereKey($solicitacao->curso_tutelado_shared_id);
        }

        if ($solicitacao->tenant_tutor_id) {
            $sharedQuery->where('tenant_tutor_id', $solicitacao->tenant_tutor_id);
        }

        $shared = $sharedQuery->first();

        if (! $shared) {
            if ($required) {
                throw ValidationException::withMessages([
                    'solicitacao' => 'O curso não tem uma tutela externa activa para receber este documento.',
                ]);
            }

            return false;
        }

        $tenantTutorId = (string) $shared->tenant_tutor_id;
        $tenantTutor = Tenant::query()->findOrFail($tenantTutorId);
        $solicitacao->loadMissing(['aluno.user', 'instituicaoOrigem']);

        $destino = $tenantTutor->runSafely(function () use (
            $shared,
            $tenantOrigemId,
            $solicitacao,
            $tenantTutorId
        ): array {
            return DB::connection('tenant')->transaction(function () use (
                $shared,
                $tenantOrigemId,
                $solicitacao,
                $tenantTutorId
            ): array {
                $cursoTutor = CursoTutelado::query()
                    ->where('tipo_tutela', 'propria')
                    ->whereHas(
                        'instituicaoCurso',
                        fn ($query) => $query->where('curso_id', $shared->curso_id)
                    )
                    ->with('instituicaoCurso.instituicao')
                    ->first();

                $instituicaoTutora = $cursoTutor?->instituicaoCurso?->instituicao;

                if (! $instituicaoTutora instanceof Instituicao || $instituicaoTutora->tipo !== 'instituto') {
                    throw ValidationException::withMessages([
                        'solicitacao' => 'A instituição tutora não tem uma unidade emissora configurada.',
                    ]);
                }

                $pedidoTutora = SolicitacaoDocumento::query()
                    ->where('tenant_origem_id', $tenantOrigemId)
                    ->where('solicitacao_origem_id', $solicitacao->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $pedidoTutora) {
                    $pedidoTutora = SolicitacaoDocumento::create([
                        'aluno_id' => null,
                        'curso_id' => $solicitacao->curso_id,
                        'turma_id' => null,
                        // O id da classe pertence à base de dados do colégio; no instituto não existe (FK).
                        'classe_id' => null,
                        'ano_lectivo_id' => $solicitacao->ano_lectivo_id,
                        'instituicao_origem_id' => null,
                        'instituicao_tutora_id' => $instituicaoTutora->getKey(),
                        'instituicao_aprovadora_id' => null,
                        'instituicao_emissora_id' => $instituicaoTutora->getKey(),
                        'tenant_tutor_id' => $tenantTutorId,
                        'tenant_origem_id' => $tenantOrigemId,
                        'solicitacao_origem_id' => $solicitacao->getKey(),
                        'curso_tutelado_shared_id' => $shared->getKey(),
                        'aluno_nome_snapshot' => $solicitacao->aluno?->user?->nome ?? 'Aluno',
                        'numero_estudante_snapshot' => $solicitacao->aluno?->user?->numero_estudante,
                        'instituicao_origem_nome_snapshot' => $solicitacao->instituicaoOrigem?->nome,
                        'numero_processo_origem' => $solicitacao->numero_processo,
                        'tipo_documento' => $solicitacao->tipo_documento,
                        'motivo' => $solicitacao->motivo,
                        'observacoes' => $solicitacao->observacoes,
                        'status' => SolicitacaoDocumento::STATUS_PAGO,
                        'estado_pagamento' => 'pago',
                        'data_aprovacao' => $solicitacao->data_aprovacao,
                        'data_pagamento_confirmado' => $solicitacao->data_pagamento_confirmado,
                        'estado_tutela' => 'solicitado',
                        'data_solicitacao' => $solicitacao->data_solicitacao,
                        'data_encaminhamento' => now(),
                    ]);

                    $pedidoTutora->notificarStatus(
                        'Novo documento para análise',
                        'Um colégio encaminhou um documento para análise e emissão.',
                        'tutela',
                    );
                } elseif ($pedidoTutora->estado_tutela === 'devolvido') {
                    $pedidoTutora->forceFill([
                        'classe_id' => null,
                        'tipo_documento' => $solicitacao->tipo_documento,
                        'status' => SolicitacaoDocumento::STATUS_PAGO,
                        'estado_pagamento' => 'pago',
                        'data_aprovacao' => $solicitacao->data_aprovacao,
                        'data_pagamento_confirmado' => $solicitacao->data_pagamento_confirmado,
                        'estado_tutela' => 'solicitado',
                        'motivo_devolucao_tutela' => null,
                        'numero_registro_tutora' => null,
                        'data_emissao' => null,
                        'data_pronto' => null,
                        'data_encaminhamento' => now(),
                    ])->save();

                    $pedidoTutora->notificarStatus(
                        'Documento reenviado',
                        'O colégio corrigiu e voltou a encaminhar este documento.',
                        'tutela',
                    );
                }

                return [
                    'solicitacao_id' => (string) $pedidoTutora->getKey(),
                    'instituicao_id' => (string) $instituicaoTutora->getKey(),
                    'status' => $pedidoTutora->status,
                ];
            });
        });

        $solicitacao->forceFill([
            'tenant_tutor_id' => $tenantTutorId,
            'curso_tutelado_shared_id' => $shared->getKey(),
            'instituicao_tutora_id' => $destino['instituicao_id'],
            'instituicao_emissora_id' => $destino['instituicao_id'],
            'solicitacao_tutora_id' => $destino['solicitacao_id'],
            'data_encaminhamento' => now(),
            'estado_tutela' => 'solicitado',
            'motivo_devolucao_tutela' => null,
        ])->save();

        if ($destino['status'] !== $solicitacao->status) {
            SincronizarEstadoCertificado::dispatch(
                $tenantTutorId,
                $tenantOrigemId,
                $destino['solicitacao_id'],
                (string) $solicitacao->getKey(),
            )->afterCommit();
        }

        return true;
    }
}
