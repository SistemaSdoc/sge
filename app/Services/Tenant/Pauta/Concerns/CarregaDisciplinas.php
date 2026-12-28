<?php

namespace App\Services\Tenant\Pauta\Concerns;

use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use Illuminate\Support\Collection;

trait CarregaDisciplinas
{
    private function carregarDisciplinas(Turma $turma): Collection
    {
        return TurmaDisciplinaProfessor::with([
            'classeTurnoDisciplina.disciplina',
            'professor.user:id,nome',
        ])
            ->where('turma_id', $turma->id)
            ->orderBy('created_at')
            ->get()
            ->groupBy('classe_turno_disciplina_id')
            ->map(function ($atribuicoes): array {
                $tdpDasNotas = $atribuicoes->first();
                $professor = $atribuicoes
                    ->first(fn ($atribuicao) => $atribuicao->professor !== null)
                    ?->professor;

                return [
                    'tdp' => $tdpDasNotas,
                    'tdp_ids' => $atribuicoes->pluck('id')->all(),
                    'professor' => $professor,
                ];
            })
            ->map(fn (array $dados) => [
                'id' => $dados['tdp']->classeTurnoDisciplina?->disciplina?->id,
                'classe_turno_disciplina_id' => $dados['tdp']->classe_turno_disciplina_id,
                'sigla' => $dados['tdp']->classeTurnoDisciplina?->disciplina?->sigla,
                'nome' => $dados['tdp']->classeTurnoDisciplina?->disciplina?->nome,
                'tdp_id' => $dados['tdp']->id,
                'tdp_ids' => $dados['tdp_ids'],
                'professor' => $dados['professor'] ? [
                    'id' => $dados['professor']->id,
                    'nome' => $dados['professor']->user?->nome,
                ] : null,
            ])
            ->filter(fn ($d) => $d['id'] !== null)
            ->values();
    }
}
