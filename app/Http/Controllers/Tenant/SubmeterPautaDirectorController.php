<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\PautaStatus;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SubmeterPautaDirectorController extends Controller
{
    public function store(Request $request, string $turmaId): RedirectResponse
    {
        $validated = $request->validate([
            'periodo' => 'required|integer|in:1,2,3',
        ]);

        $periodo = (int) $validated['periodo'];

        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        $turma = Turma::query()
            ->with('cursoClasseTurno.cursoClasse.cursoTutelado')
            ->findOrFail($turmaId);

        $cursoTutelado = $turma->cursoClasseTurno?->cursoClasse?->cursoTutelado;

        abort_if($cursoTutelado === null, 404);

        // Só o coordenador do curso pode submeter ao director.
        $professorId = $user->professor?->id;

        abort_unless(
            $professorId !== null
                && $cursoTutelado->professores()
                    ->where('professor_id', $professorId)
                    ->wherePivot('coordenador', true)
                    ->exists(),
            403,
            'Apenas a coordenação do curso pode submeter pautas ao director.'
        );

        DB::transaction(function () use ($turma, $periodo, $user): void {
            $tdpIds = TurmaDisciplinaProfessor::query()
                ->where('turma_id', $turma->id)
                ->pluck('id');

            abort_if($tdpIds->isEmpty(), 422, 'A turma não tem disciplinas associadas.');

            $statuses = PautaStatus::query()
                ->whereIn('turma_disciplina_professor_id', $tdpIds)
                ->where('periodo', $periodo)
                ->where('status', 'finalizada')
                ->whereNull('submetida_director_em')
                ->get();

            abort_if(
                $statuses->isEmpty(),
                422,
                'Não há pautas finalizadas por submeter neste período.'
            );

            foreach ($statuses as $status) {
                $status->update([
                    'submetida_director_em' => now(),
                    'submetida_director_por' => $user->id,
                ]);
            }
        });

        return back()->with('success', 'Pauta submetida ao director.');
    }
}