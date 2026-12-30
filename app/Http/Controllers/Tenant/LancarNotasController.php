<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Nota;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LancarNotasController extends Controller
{
    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        abort_unless(
            $user
                && $user->can('notas.create')
                && $user->instituicao_id !== null
                && ! $user->hasRole('Secretario do Curso')
                && $user->hasAnyRole([
                    'Director',
                    'Subdirector',
                    'Secretaria',
                    'Professor',
                ]),
            403
        );

        $gate = Gate::forUser($user);

        $atribuicoes = TurmaDisciplinaProfessor::query()
            ->with([
                'turma.cursoClasseTurno.cursoClasse.classe',
                'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso',
                'turma.cursoClasseTurno.turno',
                'classeTurnoDisciplina.disciplina',
                'classeTurnoDisciplina.anoLectivo',
            ])
            ->get()
            ->filter(fn (TurmaDisciplinaProfessor $tdp) => $gate->allows('view', $tdp)
                && $gate->allows('create', [Nota::class, $tdp])
            )
            ->map(function (TurmaDisciplinaProfessor $tdp): array {
                $turma = $tdp->turma;
                $cursoClasseTurno = $turma?->cursoClasseTurno;
                $cursoClasse = $cursoClasseTurno?->cursoClasse;
                $cursoTutelado = $cursoClasse?->cursoTutelado;
                $instituicaoCurso = $cursoTutelado?->instituicaoCurso;
                $classeTurnoDisciplina = $tdp->classeTurnoDisciplina;

                return [
                    'id' => $tdp->id,
                    'disciplina' => $classeTurnoDisciplina?->disciplina?->nome,
                    'turma' => $turma?->nome,
                    'classe' => $cursoClasse?->classe?->nome,
                    'turno' => $cursoClasseTurno?->turno?->nome,
                    'ano_lectivo' => $classeTurnoDisciplina?->anoLectivo?->nome,
                    'url' => route(
                        'tenant.dashboard.instituicoes.cursos-tutelados.classes.turnos.turmas.disciplinas.notas.create',
                        [
                            'instituicao' => $instituicaoCurso?->instituicao_id,
                            'cursoTutelado' => $cursoTutelado?->id,
                            'cursoClasse' => $cursoClasse?->id,
                            'cursoClasseTurno' => $cursoClasseTurno?->id,
                            'turma' => $turma?->id,
                            'classeTurnoDisciplina' => $classeTurnoDisciplina?->id,
                        ]
                    ),
                ];
            })
            ->filter(fn (array $item) => filled($item['disciplina'])
                && filled($item['turma'])
                && filled($item['url'])
            )
            ->values();

        return Inertia::render('tenant/lancar-notas/index', [
            'atribuicoes' => $atribuicoes,
        ]);
    }
}
