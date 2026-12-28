<?php

namespace App\Services\Tenant;

use App\Models\Tenant\JustificativaNaoSubmissao;
use App\Models\Tenant\PrazoProva;
use App\Models\Tenant\Professor;
use App\Models\Tenant\SubmissaoProva;
use App\Models\Tenant\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PrazosAlertaService
{
    /**
     * Lista os prazos em que o professor ainda tem uma turma elegível para submeter.
     *
     * Regras:
     *  - inclui prazos dentro da janela de submissão ou com reenvio ativo após rejeição;
     *  - exclui turmas já submetidas ou com justificativa recusada;
     *  - aplica a mesma abrangência de turmas usada na página de submissões abertas.
     */
    public function paraProfessor(User $user): Collection
    {
        $professor = $user->professor;

        if (! $professor) {
            return collect();
        }

        $prazos = PrazoProva::query()
            ->where('instituicao_id', $user->instituicao_id)
            ->where(function ($query) use ($professor): void {
                $query->where(function ($active): void {
                    $active->where('status', 'aberto')
                        ->where('data_inicio', '<=', now())
                        ->where('data_limite', '>=', now());
                })->orWhereExists(function ($submissoes) use ($professor): void {
                    $submissoes->selectRaw('1')
                        ->from('submissoes_provas')
                        ->whereColumn('submissoes_provas.prazo_prova_id', 'prazos_provas.id')
                        ->where('submissoes_provas.professor_id', $professor->id)
                        ->where('submissoes_provas.estado', 'rejeitado')
                        ->whereNotNull('submissoes_provas.prazo_reenvio_ate')
                        ->where('submissoes_provas.prazo_reenvio_ate', '>=', now());
                });
            })
            ->orderBy('data_limite')
            ->with(['disciplina', 'classe'])
            ->get();

        if ($prazos->isEmpty()) {
            return collect();
        }

        // Pré-carrega submissões e justificativas do professor
        $submissoes = SubmissaoProva::query()
            ->whereIn('prazo_prova_id', $prazos->pluck('id'))
            ->where('professor_id', $professor->id)
            ->where('estado', '!=', 'substituido')
            ->orderByDesc('versao')
            ->get()
            ->groupBy('prazo_prova_id')
            ->map(fn ($g) => $g->groupBy('turma_id')->map->first());

        $justificativas = JustificativaNaoSubmissao::query()
            ->whereIn('prazo_prova_id', $prazos->pluck('id'))
            ->where('professor_id', $professor->id)
            ->get()
            ->groupBy('prazo_prova_id')
            ->map(fn ($group) => $group->keyBy('turma_id'));

        $resultado = collect();

        foreach ($prazos as $prazo) {
            $turmas = $this->turmasDoProfessorNoPrazo($prazo, $professor);

            if ($turmas->isEmpty()) {
                continue;
            }

            $subsDoPrazo = $submissoes->get($prazo->id, collect());
            $justificativasDoPrazo = $justificativas->get($prazo->id, collect());
            $turmasPendentes = $turmas->filter(function ($turma) use (
                $prazo,
                $subsDoPrazo,
                $justificativasDoPrazo
            ): bool {
                $submissao = $subsDoPrazo->get($turma->id);
                $justificativa = $justificativasDoPrazo->get($turma->id);

                if ($submissao !== null && $submissao->estado !== 'rejeitado') {
                    return false;
                }

                if ($justificativa?->status === 'recusada') {
                    return false;
                }

                $temJanelaReenvio = $submissao?->estado === 'rejeitado'
                    && $submissao->prazo_reenvio_ate?->isFuture();

                return $prazo->isAberto() || $temJanelaReenvio;
            });

            if ($turmasPendentes->isEmpty()) {
                continue;
            }

            // Detalhe por turma
            $turmasInfo = $turmas->map(function ($turma) use ($subsDoPrazo) {
                $sub = $subsDoPrazo->get($turma->id);

                return [
                    'turma_id' => $turma->id,
                    'turma_nome' => $turma->nome,
                    'submeteu' => $sub !== null && $sub->estado !== 'rejeitado',
                    'submissao_id' => $sub?->id,
                    'estado' => $sub?->estado,
                    'estado_label' => $sub?->estado_label,
                ];
            })->values();

            $totalTurmas = $turmasInfo->count();
            $totalSubmetidas = $turmasInfo->where('submeteu', true)->count();
            $tudoSubmetido = $totalTurmas > 0 && $totalSubmetidas === $totalTurmas;

            $justificativa = $justificativas->get($prazo->id)?->first();
            $diasRestantes = (int) now()->diffInDays($prazo->data_limite, false);

            $resultado->push([
                'prazo_id' => $prazo->id,
                'titulo' => $prazo->titulo ?? $prazo->tipo_prova,
                'disciplina' => $prazo->disciplina?->nome ?? 'Todas',
                'classe' => $prazo->classe?->nome ?? 'Todas',
                'periodo' => $prazo->periodo,
                'data_limite' => $prazo->data_limite->format('d/m/Y H:i'),
                'dias_restantes' => $diasRestantes,
                'urgente' => $diasRestantes <= 2,
                'expirado' => $diasRestantes < 0,
                'status' => $prazo->status,
                'total_turmas' => $totalTurmas,
                'total_submetidas' => $totalSubmetidas,
                'tudo_submetido' => $tudoSubmetido,   // dentro do array
                'turmas' => $turmasInfo,
                'justificativa' => $justificativa ? [
                    'status' => $justificativa->status,
                    'status_label' => $justificativa->status_label,
                ] : null,
                'url' => route('tenant.dashboard.professor.provas.submeter', $prazo->id),
            ]);
        }

        return $resultado->values();
    }

    private function turmasDoProfessorNoPrazo(
        PrazoProva $prazo,
        Professor $professor
    ): Collection {
        $query = DB::table('turma_disciplina_professor as tdp')
            ->join('classe_turno_disciplina as ctd', 'tdp.classe_turno_disciplina_id', '=', 'ctd.id')
            ->join('curso_classe_turno as cct', 'ctd.curso_classe_turno_id', '=', 'cct.id')
            ->join('turmas as t', 't.curso_classe_turno_id', '=', 'cct.id')
            ->join('curso_classe as cc', 'cct.curso_classe_id', '=', 'cc.id')
            ->join('classes as c', 'cc.classe_id', '=', 'c.id')
            ->where('tdp.professor_id', $professor->id);

        if ($prazo->disciplina_id) {
            $query->where('ctd.disciplina_id', $prazo->disciplina_id);
        }

        if ($prazo->classe_id) {
            $query->where('cc.classe_id', $prazo->classe_id);
        } elseif (is_null($prazo->disciplina_id)) {
            $query->whereIn('c.ordem', [10, 11, 12, 13]);
        }

        return $query
            ->select('t.id', 't.nome')
            ->distinct()
            ->orderBy('t.nome')
            ->get()
            ->map(fn ($t) => (object) ['id' => $t->id, 'nome' => $t->nome]);
    }
}
