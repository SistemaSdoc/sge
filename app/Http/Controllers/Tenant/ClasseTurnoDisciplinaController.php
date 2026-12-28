<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\AnoLectivo;
use App\Models\Central\Disciplina;
use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\ClasseTurnoDisciplina;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Rules\CentralAnoLectivoExists;
use App\Services\Tenant\AnoLectivo\AnoLectivoResolverService;
use App\Services\Tenant\TenantAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ClasseTurnoDisciplinaController extends Controller
{
    public function __construct(private readonly AnoLectivoResolverService $anoLectivoResolverService) {}

    public function create(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
    ) {
        Gate::authorize('update', $cursoTutelado);
        $this->authorize('create', ClasseTurnoDisciplina::class);

        return Inertia::render('tenant/cursos-tutelados/classes/turnos/disciplinas/create', [
            'disciplinas' => Disciplina::select('id', 'nome')->where('status', 1)->orderBy('nome')->get(),
            'anosLectivos' => AnoLectivo::select('id', 'nome')->orderByDesc('data_inicio')->get(),
            'anoLectivoId' => request('ano_lectivo_id')
                ?? $this->anoLectivoResolverService->obterAnoLectivoDefault(),
            'instituicao' => $instituicao->only('id'),
            'cursoTutelado' => [
                'id' => $cursoTutelado->id,
                'nome' => $cursoTutelado->instituicaoCurso->curso->nome,
            ],
            'cursoClasse' => [
                'id' => $cursoClasse->id,
                'nome' => $cursoClasse->classe->nome,
            ],
            'cursoClasseTurno' => [
                'id' => $cursoClasseTurno->id,
                'nome' => $cursoClasseTurno->turno->nome,
            ],
        ]);
    }

    public function store(
        Request $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        TenantAuditLogger $auditLogger,
    ) {
        Gate::authorize('update', $cursoTutelado);
        $this->authorize('create', ClasseTurnoDisciplina::class);

        $request->validate([
            'disciplina_ids' => 'required|array|min:1',
            'disciplina_ids.*' => [
                'uuid',
                Rule::exists(config('tenancy.database.central_connection').'.disciplinas', 'id')
                    ->where('status', 1),
            ],
            'carga_horaria' => 'nullable|string|max:255',
            'tem_professor' => 'nullable|boolean',
            'ano_lectivo_id' => ['nullable', 'uuid', new CentralAnoLectivoExists],
        ]);

        $anoLectivoId = $request->input('ano_lectivo_id')
            ?? $this->anoLectivoResolverService->obterAnoLectivoDefault();

        // Buscar as que já existem para ignorar duplicadas no mesmo ano lectivo
        $jaExistentes = ClasseTurnoDisciplina::where('curso_classe_turno_id', $cursoClasseTurno->id)
            ->where('ano_lectivo_id', $anoLectivoId)
            ->whereIn('disciplina_id', $request->disciplina_ids)
            ->pluck('disciplina_id')
            ->toArray();

        $novas = array_diff($request->disciplina_ids, $jaExistentes);

        if (empty($novas)) {
            return back()->withErrors([
                'disciplina_ids' => 'Todas as disciplinas já estão associadas.',
            ]);
        }

        $disciplinasCriadas = [];
        foreach (array_values($novas) as $disciplinaId) {
            $disciplinasCriadas[] = ClasseTurnoDisciplina::create([
                'curso_classe_turno_id' => $cursoClasseTurno->id,
                'disciplina_id' => $disciplinaId,
                'carga_horaria' => $request->carga_horaria,
                'tem_professor' => $request->tem_professor ?? false,
                'ano_lectivo_id' => $anoLectivoId,
            ]);
        }
        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_STRUCTURE_CREATED,
            $cursoClasseTurno,
            'Disciplinas associadas ao turno',
            [
                'disciplina_ids' => collect($disciplinasCriadas)->pluck('disciplina_id')->all(),
                'ano_lectivo_id' => $anoLectivoId,
                'carga_horaria' => $request->input('carga_horaria'),
            ],
        );

        return redirect()->intended(route('tenant.dashboard.cursos-tutelados.classes.show', [
            'instituicao' => $instituicao->id,
            'cursoTutelado' => $cursoTutelado->id,
            'cursoClasse' => $cursoClasse->id,
            'cursoClasseTurno' => $cursoClasseTurno->id,
            'ano_lectivo_id' => $anoLectivoId,
        ]))->with('success', 'Turma criada com sucesso!');

    }

    public function edit(
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        ClasseTurnoDisciplina $classeTurnoDisciplina
    ) {
        $this->authorize('update', $classeTurnoDisciplina);

        return Inertia::render(
            'tenant/cursos-tutelados/classes/turnos/disciplinas/edit',
            [
                'disciplina' => $classeTurnoDisciplina,
                'instituicao' => $instituicao->only('id', 'nome'),
                'cursoTutelado' => $cursoTutelado->only('id', 'nome'),
                'cursoClasse' => $cursoClasse->only('id', 'nome'),
                'cursoClasseTurno' => $cursoClasseTurno->only('id', 'nome'),
                'instituicaoId' => $instituicao->id,
                'cursoId' => $cursoTutelado->id,
                'classeId' => $cursoClasse->id,
                'turnoId' => $cursoClasseTurno->id,
                'anosLectivos' => AnoLectivo::select('id', 'nome')->orderByDesc('data_inicio')->get(),
                'anoLectivoId' => $classeTurnoDisciplina->ano_lectivo_id,
            ]
        );
    }

    public function update(
        Request $request,
        Instituicao $instituicao,
        InstituicaoCurso $instituicaoCurso,
        Turma $turma,
        ClasseTurnoDisciplina $classeTurnoDisciplina,
        TenantAuditLogger $auditLogger,
    ) {
        $this->authorize('update', $classeTurnoDisciplina); // ← corrigir permissão (era 'delete')

        $request->validate([
            'ano_lectivo_id' => ['nullable', 'uuid', new CentralAnoLectivoExists],
            'carga_horaria' => 'nullable|string|max:255',
            'tem_professor' => 'nullable|boolean',
        ]);

        $before = $classeTurnoDisciplina->only(['ano_lectivo_id', 'carga_horaria', 'tem_professor']);
        $professorAnteriorId = $classeTurnoDisciplina->turmaDisciplinaProfessores()
            ->whereNotNull('professor_id')
            ->value('professor_id');
        DB::transaction(function () use ($request, $classeTurnoDisciplina) {

            $classeTurnoDisciplina->update([
                'ano_lectivo_id' => $request->input('ano_lectivo_id', $classeTurnoDisciplina->ano_lectivo_id),
                'carga_horaria' => $request->carga_horaria,
                'tem_professor' => $request->filled('professor_id'),
            ]);

            // Actualizar professor se veio no request
            if ($request->filled('professor_id')) {
                TurmaDisciplinaProfessor::updateOrCreate(
                    ['classe_turno_disciplina_id' => $classeTurnoDisciplina->id],
                    ['professor_id' => $request->professor_id]
                );
            }
        });
        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_STRUCTURE_UPDATED,
            $classeTurnoDisciplina,
            'Disciplina do turno',
            [
                'before' => $before,
                'after' => $classeTurnoDisciplina->only(['ano_lectivo_id', 'carga_horaria', 'tem_professor']),
            ],
        );
        if ($request->filled('professor_id')) {
            $auditLogger->record(
                $request,
                $request->user(),
                AuditEvent::ACTION_TEACHER_ASSIGNED,
                $classeTurnoDisciplina,
                'Professor atribuído à disciplina',
                [
                    'professor_id' => $request->input('professor_id'),
                    'previous_professor_id' => $professorAnteriorId,
                    'turma_id' => $turma->id,
                ],
            );
        }

        return response()->json(['message' => 'Actualizado com sucesso.'], 200);
    }

    public function destroy(
        Request $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        ClasseTurnoDisciplina $classeTurnoDisciplina,
        TenantAuditLogger $auditLogger,
    ) {
        $this->authorize('delete', $classeTurnoDisciplina);

        abort_if($classeTurnoDisciplina->curso_classe_turno_id !== $cursoClasseTurno->id, 404);

        // Bloquear apenas se tem professor efectivamente atribuído
        $temProfessores = $classeTurnoDisciplina->turmaDisciplinaProfessores()
            ->whereNotNull('professor_id')
            ->exists();

        if ($temProfessores) {
            return back()->withErrors([
                'message' => 'Não é possível remover uma disciplina com professores associados.',
            ]);
        }

        DB::transaction(function () use ($classeTurnoDisciplina) {
            $tdps = $classeTurnoDisciplina->turmaDisciplinaProfessores()
                ->whereNull('professor_id')
                ->get();

            foreach ($tdps as $tdp) {
                $tdp->solicitacoesEdicaoPauta()->delete();
                $tdp->pautaStatuses()->delete();
                $tdp->notas()->delete();
                $tdp->delete();
            }

            $classeTurnoDisciplina->delete();
        });
        $auditLogger->record(
            $request,
            $request->user(),
            AuditEvent::ACTION_STRUCTURE_DELETED,
            $classeTurnoDisciplina,
            'Disciplina do turno',
            [],
        );

        return back()->with('success', 'Disciplina removida com sucesso.');
    }
}
