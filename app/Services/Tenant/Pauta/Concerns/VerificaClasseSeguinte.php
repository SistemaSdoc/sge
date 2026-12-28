<?php

namespace App\Services\Tenant\Pauta\Concerns;

use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\TurmaAluno;
use Illuminate\Support\Collection;

trait VerificaClasseSeguinte
{
    private function disciplinasNaClasseSeguinte(TurmaAluno $turmaAluno): Collection
    {
        $cursoClasse = $turmaAluno->turma->cursoClasseTurno->cursoClasse;
        $ordemActual = $cursoClasse->classe->ordem;
        $cursoTuteladoId = $cursoClasse->curso_tutelado_id;

        $classeSeguinte = CursoClasse::query()
            ->where('curso_tutelado_id', $cursoTuteladoId)
            ->whereHas('classe', fn ($q) => $q->where('ordem', $ordemActual + 1))
            ->with(['cursoClasseTurnos.classeTurnoDisciplinas'])
            ->first();

        if (! $classeSeguinte) {
            return collect();
        }

        return $classeSeguinte->cursoClasseTurnos
            ->flatMap(fn ($turno) => $turno->classeTurnoDisciplinas)
            ->pluck('disciplina_id')
            ->unique()
            ->values();
    }
}
