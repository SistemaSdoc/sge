<?php

namespace App\Services\Tenant\Pap;

use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Professor;
use App\Models\Tenant\Turma;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DistribuicaoTutorPapService
{
    private const LIMITE_GRUPOS_PAP = 5;

    /**
     * Devolve tutores abaixo da meta ou, quando todos a atingem, os de menor carga.
     *
     * Na edição, exclui o grupo actual do cálculo da carga.
     */
    public function professoresDisponiveis(
        CursoTutelado $cursoTutelado,
        Turma $turma,
        ?GrupoPap $grupoPap = null,
    ): Collection {
        $professores = $this->professoresOpap($cursoTutelado);

        if ($professores->isEmpty()) {
            return collect();
        }

        $idsDisponiveis = $this->idsDisponiveis(
            $cursoTutelado,
            $turma,
            $professores->modelKeys(),
            $grupoPap,
        );

        return $professores
            ->filter(fn (Professor $professor): bool => $idsDisponiveis->contains(
                (string) $professor->getKey()
            ))
            ->values();
    }

    /**
     * Valida uma nova atribuição e protege a distribuição contra concorrência.
     */
    public function validarAtribuicao(
        CursoTutelado $cursoTutelado,
        Turma $turma,
        string $professorId,
        ?GrupoPap $grupoPap = null,
    ): void {
        // Bloqueia as associações OPAP deste curso durante a validação e gravação.
        $idsOpap = DB::table('curso_tutelado_professor')
            ->where('curso_tutelado_id', $cursoTutelado->getKey())
            ->where('opap', true)
            ->orderBy('professor_id')
            ->lockForUpdate()
            ->pluck('professor_id')
            ->map(fn ($id): string => (string) $id);

        if (! $idsOpap->contains($professorId)) {
            throw ValidationException::withMessages([
                'professor_tutor_id' => 'O professor seleccionado não está habilitado para orientar grupos PAP neste curso.',
            ]);
        }

        $idsDisponiveis = $this->idsDisponiveis(
            $cursoTutelado,
            $turma,
            $idsOpap->all(),
            $grupoPap,
        );

        if (! $idsDisponiveis->contains($professorId)) {
            throw ValidationException::withMessages([
                'professor_tutor_id' => 'Este professor não está disponível nesta ronda. A distribuição favorece tutores abaixo da meta de cinco grupos e, depois, os tutores com menor carga.',
            ]);
        }
    }

    /**
     * Obtém os professores associados ao curso com OPAP activo.
     */
    private function professoresOpap(CursoTutelado $cursoTutelado): Collection
    {
        return $cursoTutelado->professores()
            ->wherePivot('opap', true)
            ->with('user:id,nome')
            ->get();
    }

    /**
     * Devolve os IDs abaixo da meta ou, se todos a atingiram, os de menor carga.
     *
     * @param  array<int, string>  $professorIds
     */
    private function idsDisponiveis(
        CursoTutelado $cursoTutelado,
        Turma $turma,
        array $professorIds,
        ?GrupoPap $grupoPap = null,
    ): Collection {
        if ($professorIds === []) {
            return collect();
        }

        $cargas = GrupoPap::query()
            ->selectRaw('professor_tutor_id, COUNT(*) as total')
            ->whereIn('professor_tutor_id', $professorIds)
            ->whereNull('encerrado_em')
            ->where('status_aprovacao', '<>', GrupoPap::APROVACAO_ARQUIVADO)
            ->whereHas(
                'turma',
                fn ($query) => $query
                    ->where('ano_lectivo_id', $turma->ano_lectivo_id)
                    ->whereHas(
                        'cursoClasseTurno.cursoClasse',
                        fn ($cursoClasseQuery) => $cursoClasseQuery
                            ->where('curso_tutelado_id', $cursoTutelado->getKey())
                    )
            )
            ->when($grupoPap, fn ($query) => $query->where('id', '<>', $grupoPap->getKey()))
            ->groupBy('professor_tutor_id')
            ->pluck('total', 'professor_tutor_id');

        $cargasPorProfessor = collect($professorIds)
            ->mapWithKeys(fn (string $id): array => [
                $id => (int) ($cargas[$id] ?? 0),
            ]);

        $abaixoDaMeta = $cargasPorProfessor
            ->filter(fn (int $total): bool => $total < self::LIMITE_GRUPOS_PAP)
            ->keys();

        if ($abaixoDaMeta->isNotEmpty()) {
            return $abaixoDaMeta->values();
        }

        $menorCarga = $cargasPorProfessor->min();

        return $cargasPorProfessor
            ->filter(fn (int $total): bool => $total === $menorCarga)
            ->keys()
            ->values();
    }
}
