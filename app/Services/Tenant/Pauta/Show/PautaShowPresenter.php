<?php

namespace App\Services\Tenant\Pauta\Show;

use App\Models\Tenant\PautaStatus;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;
use App\Services\Tenant\Pauta\PautaService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Prepara os dados da pauta apresentados na página de uma turma.
 */
final class PautaShowPresenter
{
    public function __construct(private readonly PautaService $pautaService) {}

    /**
     * Valida o ano lectivo e monta as props da página da pauta.
     *
     * @return array<string, mixed>
     */
    public function apresentar(Turma $turma, Request $request): array
    {
        $anoLectivoId = $request->query('ano_lectivo_id', $turma->ano_lectivo_id);

        abort_if((string) $turma->ano_lectivo_id !== (string) $anoLectivoId, 404);

        $periodo = $request->query('periodo', '1');

        $perPage = min((int) $request->query('per_page', 10), 100);

        $filtro = $request->query('filtro');

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $tdpIds = TurmaDisciplinaProfessor::query()
            ->where('turma_id', $turma->id)
            ->pluck('id');

        return [
            'cursoTutelado' => $turma->cursoClasseTurno?->cursoClasse?->cursoTutelado?->only('id'),
            'pauta' => $this->pautaService->gerarPauta($turma, $periodo, $perPage, $filtro),
            'periodo' => $periodo,
            'turma_id' => (string) $turma->getKey(),
            'filtro' => $filtro,
            'anoLectivo' => $turma->anoLectivo,
            'can' => [
                'submeter_director' => $this->podeSubmeterDirector($user, $turma, (int) $periodo),
                'status_submissao' => [
                    1 => $this->statusSubmissao($tdpIds, 1),
                    2 => $this->statusSubmissao($tdpIds, 2),
                    3 => $this->statusSubmissao($tdpIds, 3),
                ],
            ],
        ];
    }

    private function podeSubmeterDirector(User $user, Turma $turma, int $periodo): bool
    {
        $professorId = $user->professor?->id;

        if ($professorId === null) {
            return false;
        }

        $cursoTutelado = $turma->cursoClasseTurno?->cursoClasse?->cursoTutelado;

        if (! $cursoTutelado) {
            return false;
        }

        $ehCoordenador = $cursoTutelado->professores()
            ->where('professor_id', $professorId)
            ->wherePivot('coordenador', true)
            ->exists();

        if (! $ehCoordenador) {
            return false;
        }

        $tdpIds = TurmaDisciplinaProfessor::query()
            ->where('turma_id', $turma->id)
            ->pluck('id');

        return PautaStatus::query()
            ->whereIn('turma_disciplina_professor_id', $tdpIds)
            ->where('periodo', $periodo)
            ->where('status', 'finalizada')
            ->whereNull('submetida_director_em')
            ->exists();
    }

    private function statusSubmissao(Collection $tdpIds, int $periodo): string
    {
        $finalizadas = PautaStatus::query()
            ->whereIn('turma_disciplina_professor_id', $tdpIds)
            ->where('periodo', $periodo)
            ->where('status', 'finalizada')
            ->count();

        $submetidas = PautaStatus::query()
            ->whereIn('turma_disciplina_professor_id', $tdpIds)
            ->where('periodo', $periodo)
            ->where('status', 'finalizada')
            ->whereNotNull('submetida_director_em')
            ->count();

        if ($finalizadas === 0) {
            return 'sem_pauta';
        }

        if ($finalizadas === $submetidas) {
            return 'submetida';
        }

        return 'aguarda_submissao';
    }

    /**
     * Define as relações necessárias para apresentar a pauta.
     *
     * @return list<string>
     */
    public function relacoesNecessarias(): array
    {
        return [
            'cursoClasseTurno.cursoClasse.cursoTutelado',
            'cursoClasseTurno.cursoClasse.classe:id,nome',
            'cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.curso:id,nome',
            'cursoClasseTurno.turno:id,nome',
            'anoLectivo:id,nome',
        ];
    }
}