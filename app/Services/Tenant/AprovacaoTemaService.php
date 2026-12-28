<?php

namespace App\Services\Tenant;

use App\Enums\TemaPapStatus;
use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\HistoricoAprovacaoPap;
use App\Models\Tenant\User;
use App\Notifications\Pap\TemaSubmetidoAoTutorNotification;
use App\Traits\NotificaGrupoPap;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AprovacaoTemaService
{
    use NotificaGrupoPap;

    public function __construct(private readonly CrossTenantAccessService $crossTenantAccessService) {}

    /**
     * Buscar temas PAP pendentes dos cursos
     * tutelados onde o professor é coordenador.
     */
    public function temasPendentesParaCoordenador(User $user): Collection
    {
        $professor = $user->professor;
        $professorId = $professor?->getKey();
        $instituicaoId = $user->instituicao_id;

        if (! $professorId || ! $instituicaoId) {
            return collect();
        }

        // Inclui os cursos próprios da instituição e os cursos tutelados activos.
        $cursosTutelados = CursoTutelado::query()
            ->where('instituicao_tutora_id', $instituicaoId)
            ->whereHas(
                'professores',
                function ($query) use ($professorId) {
                    $query->where('professor_id', $professorId)
                        ->where('coordenador', 1);  // ← Verificar se é coordenador
                }
            )
            ->pluck('id');

        $temasPendentes = $this->temasPendentesDosCursos($cursosTutelados);

        $this->crossTenantAccessService->vinculosVisiveisPorProfessor($user)
            ->each(function (CursoTuteladoShared $shared) use (&$temasPendentes): void {
                $tenantTutelado = Tenant::query()->find($shared->tenant_tutelado_id);

                if (! $tenantTutelado) {
                    return;
                }

                $temasPendentes = $temasPendentes->merge($tenantTutelado->run(
                    fn (): Collection => $this->temasPendentesDosCursos(
                        collect([$shared->curso_tutelado_tutelado_id])
                    )
                ));
            });

        return $temasPendentes->sortByDesc('created_at')->values();
    }

    private function temasPendentesDosCursos(Collection $cursoTuteladoIds): Collection
    {
        if ($cursoTuteladoIds->isEmpty()) {
            return collect();
        }

        return GrupoPap::query()
            ->where('status_aprovacao', TemaPapStatus::PENDENTE->value)
            ->whereHas(
                'turma.cursoClasseTurno.cursoClasse',
                fn ($query) => $query->whereIn('curso_tutelado_id', $cursoTuteladoIds)
            )
            ->with([
                'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso',
                'professor.user',
                'elementos.aluno',
            ])
            ->latest()
            ->get();
    }

    /**
     * Aprovar tema PAP
     */
    public function aprovar(
        GrupoPap $grupoPap,
        User $user,
        ?string $comentario = null,
        ?string $actorTenantId = null,
    ): bool {
        return $this->alterarEstado(
            $grupoPap,
            $user,
            'aprovado',
            $comentario,
            $actorTenantId
        );
    }

    /**
     * Reprovar tema PAP
     */
    public function reprovar(
        GrupoPap $grupoPap,
        User $user,
        string $motivo,
        ?string $actorTenantId = null,
    ): bool {
        return $this->alterarEstado(
            $grupoPap,
            $user,
            'reprovado',
            $motivo,
            $actorTenantId
        );
    }

    /**
     * Solicitar melhoria no tema PAP
     */
    public function solicitarMelhoria(
        GrupoPap $grupoPap,
        User $user,
        string $recomendacao,
        ?string $actorTenantId = null,
    ): bool {
        return $this->alterarEstado(
            $grupoPap,
            $user,
            GrupoPap::APROVACAO_MELHORIA_COORDENACAO,
            $recomendacao,
            $actorTenantId,
        );
    }

    /**
     * Alterar estado do tema PAP
     * e criar registo no histórico.
     */
    private function alterarEstado(
        GrupoPap $grupoPap,
        User $user,
        string $novoEstado,
        ?string $comentario = null,
        ?string $actorTenantId = null,
    ): bool {
        if (! $grupoPap->podeSerAprovado()) {
            return false;
        }

        $currentTenantId = tenancy()->tenant?->getTenantKey();

        if ($currentTenantId === null) {
            throw new \LogicException('Não é possível aprovar um tema sem um tenant activo.');
        }

        $actorTenantId ??= (string) $currentTenantId;

        return DB::transaction(function () use ($grupoPap, $user, $novoEstado, $comentario, $actorTenantId, $currentTenantId) {

            $estadoAnterior = $grupoPap->status_aprovacao;
            $isExternalActor = $actorTenantId !== null
                && $actorTenantId !== (string) $currentTenantId;

            $grupoPap->update([
                'status_aprovacao' => $novoEstado,
                'aprovado_por_id' => $isExternalActor ? null : $user->id,
                'aprovado_por_externo_id' => $isExternalActor ? $user->id : null,
                'aprovado_por_externo_tenant_id' => $isExternalActor ? $actorTenantId : null,
                'aprovado_por_nome' => $isExternalActor ? $user->nome : null,
                'data_aprovacao' => now(),
                'comentario_aprovacao' => $comentario,
                ...($novoEstado === TemaPapStatus::APROVADO->value ? ['status' => 'em-andamento'] : []),
            ]);

            if ($novoEstado === TemaPapStatus::APROVADO->value) {
                app(TrabalhoPapService::class)->inicializar($grupoPap);
            }

            HistoricoAprovacaoPap::create([
                'grupo_pap_id' => $grupoPap->id,
                'utilizador_id' => $isExternalActor ? null : $user->id,
                'utilizador_externo_id' => $isExternalActor ? $user->id : null,
                'utilizador_externo_tenant_id' => $isExternalActor ? $actorTenantId : null,
                'utilizador_nome' => $isExternalActor ? $user->nome : null,
                'estado_anterior' => $estadoAnterior,
                'tema' => $grupoPap->tema_grupo,
                'estudo_caso' => $grupoPap->estudo_caso,
                'problema' => $grupoPap->problema,
                'objectivo_geral' => $grupoPap->objectivo_geral,
                'objectivos_especificos' => $grupoPap->objectivos_especificos,
                'estado_novo' => $novoEstado,
                'comentario' => $comentario,
            ]);

            // ── Notificações ──────────────────────────────────────
            $grupoPap->refresh(); // garante data_aprovacao e comentario_aprovacao frescos

            match ($novoEstado) {
                TemaPapStatus::APROVADO->value => $this->notificarTemaAprovado($grupoPap),
                TemaPapStatus::REPROVADO->value => $this->notificarTemaReprovado($grupoPap),
                GrupoPap::APROVACAO_MELHORIA_COORDENACAO => $this->notificarMelhoriasSolicitadas($grupoPap, 'coordenacao'),
                default => null,
            };
            // ──────────────────────────────────────────────────────

            return true;
        });
    }

    /**
     * Reenviar tema PAP após solicitação de melhoria.
     *
     * O colégio corrige o tema e envia novamente
     * para análise da instituição tutora.
     */
    public function reenviar(
        GrupoPap $grupoPap,
        User $user,
        array $dados
    ): bool {
        if (! $grupoPap->podeSerReenviado()) {
            return false;
        }

        return DB::transaction(function () use ($grupoPap, $user, $dados) {

            $estadoAnterior = $grupoPap->status_aprovacao;

            $grupoPap->update([
                'tema_grupo' => $dados['tema_grupo'],
                'estudo_caso' => array_key_exists('estudo_caso', $dados)
                    ? $dados['estudo_caso']
                    : $grupoPap->estudo_caso,
                'problema' => $dados['problema'] ?? null,
                'objectivo_geral' => $dados['objectivo_geral'] ?? null,
                'objectivos_especificos' => $dados['objectivos_especificos'] ?? null,
                'status_aprovacao' => GrupoPap::APROVACAO_SUBMETIDO,
                'aprovado_por_id' => null,
                'data_aprovacao' => null,
            ]);

            HistoricoAprovacaoPap::create([
                'grupo_pap_id' => $grupoPap->id,
                'utilizador_id' => $user->id,
                'estado_anterior' => $estadoAnterior,
                'tema' => $grupoPap->tema_grupo,
                'estudo_caso' => $grupoPap->estudo_caso,
                'problema' => $grupoPap->problema,
                'objectivo_geral' => $grupoPap->objectivo_geral,
                'objectivos_especificos' => $grupoPap->objectivos_especificos,
                'estado_novo' => GrupoPap::APROVACAO_SUBMETIDO,
                'comentario' => 'Tema corrigido e reenviado para revisão do professor tutor.',
            ]);

            // ── Notificações ──────────────────────────────────────
            $tutor = $grupoPap->professor?->user;
            if ($tutor) {
                $tutor->notify(new TemaSubmetidoAoTutorNotification($grupoPap));
            }
            $this->notificarTemaSubmetidoConfirmacaoAlunos($grupoPap);
            // ──────────────────────────────────────────────────────

            return true;
        });
    }
}
