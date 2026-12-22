<?php

namespace App\Services\Tenant\Pap\Aprovacao;

use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\HistoricoAprovacaoPap;
use App\Models\Tenant\TemaPapRevisao;
use App\Models\Tenant\User;
use App\Traits\NotificaGrupoPap;
use Illuminate\Support\Facades\DB;

class DecisaoTemaTutorService
{
    use NotificaGrupoPap;

    /**
     * Encaminha a proposta aprovada pelo tutor para a coordenação.
     */
    public function enviarParaCoordenacao(
        GrupoPap $grupoPap,
        User $tutor,
        ?string $comentario = null,
        ?string $actorTenantId = null,
    ): bool {
        $resultado = DB::transaction(function () use (
            $grupoPap,
            $tutor,
            $comentario,
            $actorTenantId,
        ): bool {
            $grupoPap = GrupoPap::query()
                ->whereKey($grupoPap->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $grupoPap->podeSerAprovadoPeloTutor()) {
                return false;
            }

            $actor = $this->actorAttributes($tutor, $actorTenantId);
            $grupoPap->update([
                'status_aprovacao' => GrupoPap::APROVACAO_PENDENTE,
            ]);

            $grupoPap->revisoesTema()
                ->where('estado', TemaPapRevisao::ESTADO_AGUARDA_VALIDACAO)
                ->update([
                    'estado' => TemaPapRevisao::ESTADO_CONCLUIDA,
                    'concluido_em' => now(),
                ]);

            HistoricoAprovacaoPap::create([
                'grupo_pap_id' => $grupoPap->id,
                ...$actor,
                'estado_anterior' => GrupoPap::APROVACAO_SUBMETIDO,
                'estado_novo' => GrupoPap::APROVACAO_PENDENTE,
                'tema' => $grupoPap->tema_grupo,
                'estudo_caso' => $grupoPap->estudo_caso,
                'problema' => $grupoPap->problema,
                'objectivo_geral' => $grupoPap->objectivo_geral,
                'objectivos_especificos' => $grupoPap->objectivos_especificos,
                'comentario' => $comentario ?? 'Aprovado pelo professor tutor.',
            ]);

            return true;
        }, attempts: 3);

        if ($resultado) {
            $grupoPap->refresh();
            $this->notificarTemaValidadoPeloTutor($grupoPap);
        }

        return $resultado;
    }

    /**
     * Regista as correções por campo pedidas pelo tutor.
     *
     * @param  array<string, string|null>  $correcoes
     */
    public function solicitarCorrecoes(
        GrupoPap $grupoPap,
        User $tutor,
        array $correcoes,
        ?string $actorTenantId = null,
    ): bool {
        $campos = TemaPapRevisao::CAMPOS_CORRECAO;
        $correcoes = collect($correcoes)
            ->only(array_keys($campos))
            ->filter(fn ($comentario): bool => is_string($comentario) && trim($comentario) !== '')
            ->map(fn (string $comentario): string => trim($comentario))
            ->all();

        if ($correcoes === []) {
            return false;
        }

        $recomendacao = collect($correcoes)
            ->map(fn (string $comentario, string $campo): string => $campos[$campo].":\n".$comentario)
            ->implode("\n\n");

        $resultado = DB::transaction(function () use (
            $grupoPap,
            $tutor,
            $actorTenantId,
            $correcoes,
            $recomendacao,
        ): bool {
            $grupoPap = GrupoPap::query()
                ->whereKey($grupoPap->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $grupoPap->podeSerAprovadoPeloTutor()) {
                return false;
            }

            $actor = $this->actorAttributes($tutor, $actorTenantId);
            $numero = (int) $grupoPap->revisoesTema()->max('numero') + 1;

            $grupoPap->revisoesTema()
                ->where('estado', TemaPapRevisao::ESTADO_AGUARDA_VALIDACAO)
                ->update([
                    'estado' => TemaPapRevisao::ESTADO_SUBSTITUIDA,
                    'concluido_em' => now(),
                ]);

            $revisao = $grupoPap->revisoesTema()->create([
                'numero' => $numero,
                'origem' => TemaPapRevisao::ORIGEM_TUTOR,
                ...$actor,
                'estado' => TemaPapRevisao::ESTADO_AGUARDA_CORRECAO,
                'solicitado_em' => now(),
            ]);
            $revisao->correcoes()->createMany(
                collect($correcoes)
                    ->map(fn (string $comentario, string $campo): array => [
                        'campo' => $campo,
                        'comentario' => $comentario,
                    ])
                    ->values()
                    ->all(),
            );

            $grupoPap->update([
                'status_aprovacao' => GrupoPap::APROVACAO_MELHORIA_TUTOR,
                'comentario_aprovacao' => $recomendacao,
            ]);

            HistoricoAprovacaoPap::create([
                'grupo_pap_id' => $grupoPap->id,
                ...$actor,
                'estado_anterior' => GrupoPap::APROVACAO_SUBMETIDO,
                'estado_novo' => GrupoPap::APROVACAO_MELHORIA_TUTOR,
                'tema' => $grupoPap->tema_grupo,
                'estudo_caso' => $grupoPap->estudo_caso,
                'problema' => $grupoPap->problema,
                'objectivo_geral' => $grupoPap->objectivo_geral,
                'objectivos_especificos' => $grupoPap->objectivos_especificos,
                'comentario' => $recomendacao,
            ]);

            return true;
        }, attempts: 3);

        if ($resultado) {
            $grupoPap->refresh()->loadMissing('alunos.user');
            $this->notificarMelhoriasSolicitadas($grupoPap, 'tutor');
        }

        return $resultado;
    }

    /**
     * Resolve o actor local ou externo ao tenant onde o grupo está guardado.
     *
     * @return array{
     *     utilizador_id: string|null,
     *     utilizador_externo_id: string|null,
     *     utilizador_externo_tenant_id: string|null,
     *     utilizador_nome: string|null
     * }
     */
    private function actorAttributes(User $actor, ?string $actorTenantId): array
    {
        $currentTenantId = tenancy()->tenant?->getTenantKey();
        $isExternalActor = $actorTenantId !== null
            && $currentTenantId !== null
            && $actorTenantId !== (string) $currentTenantId;

        return [
            'utilizador_id' => $isExternalActor ? null : $actor->id,
            'utilizador_externo_id' => $isExternalActor ? $actor->id : null,
            'utilizador_externo_tenant_id' => $isExternalActor ? $actorTenantId : null,
            'utilizador_nome' => $isExternalActor ? $actor->nome : null,
        ];
    }
}
