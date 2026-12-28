<?php

namespace App\Services\Tenant\Pap\Aprovacao;

use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\HistoricoAprovacaoPap;
use App\Models\Tenant\TemaPapRevisao;
use App\Models\Tenant\User;
use App\Services\Tenant\Pap\Trabalho\SubmissaoTrabalhoPapService;
use App\Traits\NotificaGrupoPap;
use Illuminate\Support\Facades\DB;

class DecisaoTemaCoordenacaoService
{
    use NotificaGrupoPap;

    /**
     * Define o serviço que inicializa o trabalho após a aprovação.
     */
    public function __construct(
        private readonly SubmissaoTrabalhoPapService $submissaoTrabalhoPapService,
    ) {}

    /**
     * Aprova a proposta de tema PAP.
     */
    public function aprovar(
        GrupoPap $grupoPap,
        User $coordenador,
        ?string $comentario = null,
        ?string $actorTenantId = null,
    ): bool {
        return $this->alterarEstado(
            $grupoPap,
            $coordenador,
            GrupoPap::APROVACAO_APROVADO,
            $comentario,
            $actorTenantId,
        );
    }

    /**
     * Reprova a proposta de tema PAP.
     */
    public function reprovar(
        GrupoPap $grupoPap,
        User $coordenador,
        string $motivo,
        ?string $actorTenantId = null,
    ): bool {
        return $this->alterarEstado(
            $grupoPap,
            $coordenador,
            GrupoPap::APROVACAO_REPROVADO,
            $motivo,
            $actorTenantId,
        );
    }

    /**
     * Solicita melhorias à proposta de tema PAP.
     */
    public function solicitarMelhoria(
        GrupoPap $grupoPap,
        User $coordenador,
        ?string $recomendacao = null,
        ?string $actorTenantId = null,
        array $correcoes = [],
    ): bool {
        $correcoes = collect($correcoes)
            ->only(array_keys(TemaPapRevisao::CAMPOS_CORRECAO))
            ->filter(fn ($comentario): bool => is_string($comentario) && trim($comentario) !== '')
            ->map(fn (string $comentario): string => trim($comentario))
            ->all();

        if ($correcoes === []) {
            return false;
        }

        $recomendacao = filled($recomendacao)
            ? trim($recomendacao)
            : collect($correcoes)
                ->map(fn (string $comentario, string $campo): string => TemaPapRevisao::CAMPOS_CORRECAO[$campo].":\n".$comentario)
                ->implode("\n\n");

        return $this->alterarEstado(
            $grupoPap,
            $coordenador,
            GrupoPap::APROVACAO_MELHORIA_COORDENACAO,
            $recomendacao,
            $actorTenantId,
            $correcoes,
        );
    }

    /**
     * Actualiza o estado do tema e regista a decisão da coordenação.
     */
    private function alterarEstado(
        GrupoPap $grupoPap,
        User $coordenador,
        string $novoEstado,
        ?string $comentario = null,
        ?string $actorTenantId = null,
        array $correcoes = [],
    ): bool {
        $currentTenantId = tenancy()->tenant?->getTenantKey();

        if ($currentTenantId === null) {
            throw new \LogicException('Não é possível aprovar um tema sem um tenant activo.');
        }

        $actorTenantId ??= (string) $currentTenantId;

        return DB::transaction(function () use (
            $grupoPap,
            $coordenador,
            $novoEstado,
            $comentario,
            $actorTenantId,
            $currentTenantId,
            $correcoes,
        ): bool {
            $grupoPap = GrupoPap::query()
                ->whereKey($grupoPap->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $grupoPap->podeSerAprovado()) {
                return false;
            }

            $estadoAnterior = $grupoPap->status_aprovacao;
            $isExternalActor = $actorTenantId !== (string) $currentTenantId;

            $grupoPap->update([
                'status_aprovacao' => $novoEstado,
                'aprovado_por_id' => $isExternalActor ? null : $coordenador->id,
                'aprovado_por_externo_id' => $isExternalActor ? $coordenador->id : null,
                'aprovado_por_externo_tenant_id' => $isExternalActor ? $actorTenantId : null,
                'aprovado_por_nome' => $isExternalActor ? $coordenador->nome : null,
                'data_aprovacao' => now(),
                'comentario_aprovacao' => $comentario,
                ...($novoEstado === GrupoPap::APROVACAO_APROVADO ? ['status' => 'em-andamento'] : []),
            ]);

            if ($novoEstado === GrupoPap::APROVACAO_MELHORIA_COORDENACAO && $correcoes !== []) {
                $agora = now();

                $grupoPap->revisoesTema()
                    ->where('estado', TemaPapRevisao::ESTADO_AGUARDA_VALIDACAO)
                    ->update([
                        'estado' => TemaPapRevisao::ESTADO_CONCLUIDA,
                        'concluido_em' => $agora,
                    ]);

                $grupoPap->revisoesTema()
                    ->where('estado', TemaPapRevisao::ESTADO_AGUARDA_CORRECAO)
                    ->update([
                        'estado' => TemaPapRevisao::ESTADO_SUBSTITUIDA,
                        'concluido_em' => $agora,
                    ]);

                $revisao = $grupoPap->revisoesTema()->create([
                    'numero' => (int) $grupoPap->revisoesTema()->max('numero') + 1,
                    'origem' => TemaPapRevisao::ORIGEM_COORDENACAO,
                    'utilizador_id' => $isExternalActor ? null : $coordenador->id,
                    'utilizador_externo_id' => $isExternalActor ? $coordenador->id : null,
                    'utilizador_externo_tenant_id' => $isExternalActor ? $actorTenantId : null,
                    'utilizador_nome' => $isExternalActor ? $coordenador->nome : null,
                    'estado' => TemaPapRevisao::ESTADO_AGUARDA_CORRECAO,
                    'solicitado_em' => $agora,
                ]);

                $revisao->correcoes()->createMany(
                    collect($correcoes)
                        ->map(fn (string $correcao, string $campo): array => [
                            'campo' => $campo,
                            'comentario' => $correcao,
                        ])
                        ->values()
                        ->all(),
                );
            }

            if ($novoEstado === GrupoPap::APROVACAO_APROVADO) {
                $this->submissaoTrabalhoPapService->inicializar($grupoPap);
            }

            HistoricoAprovacaoPap::create([
                'grupo_pap_id' => $grupoPap->id,
                'utilizador_id' => $isExternalActor ? null : $coordenador->id,
                'utilizador_externo_id' => $isExternalActor ? $coordenador->id : null,
                'utilizador_externo_tenant_id' => $isExternalActor ? $actorTenantId : null,
                'utilizador_nome' => $isExternalActor ? $coordenador->nome : null,
                'estado_anterior' => $estadoAnterior,
                'tema' => $grupoPap->tema_grupo,
                'estudo_caso' => $grupoPap->estudo_caso,
                'problema' => $grupoPap->problema,
                'objectivo_geral' => $grupoPap->objectivo_geral,
                'objectivos_especificos' => $grupoPap->objectivos_especificos,
                'estado_novo' => $novoEstado,
                'comentario' => $comentario,
            ]);

            $grupoPap->refresh();

            match ($novoEstado) {
                GrupoPap::APROVACAO_APROVADO => $this->notificarTemaAprovado($grupoPap),
                GrupoPap::APROVACAO_REPROVADO => $this->notificarTemaReprovado($grupoPap),
                GrupoPap::APROVACAO_MELHORIA_COORDENACAO => $this->notificarMelhoriasSolicitadas($grupoPap, 'coordenacao'),
                default => null,
            };

            return true;
        });
    }
}
