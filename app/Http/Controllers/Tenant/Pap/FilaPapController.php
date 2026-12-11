<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Enums\TemaPapStatus;
use App\Enums\TrabalhoPapStatus;
use App\Http\Controllers\Controller;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use App\Services\Tenant\AnoLectivo\AnoLectivoResolverService;
use App\Services\Tenant\Pap\Consultas\ListarGruposPapService;
use App\Services\Tenant\Pap\Consultas\ListarItensFilaPapService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FilaPapController extends Controller
{
    public function __construct(
        private readonly AnoLectivoResolverService $anoLectivoResolverService,
        private readonly ListarGruposPapService $listarGruposPapService,
        private readonly ListarItensFilaPapService $listarItensFilaPapService,
    ) {}

    public function temas(Request $request): Response
    {
        return $this->index($request, 'temas');
    }

    public function trabalhos(Request $request): Response
    {
        return $this->index($request, 'trabalhos');
    }

    private function index(Request $request, string $tipo): Response
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();

        Gate::forUser($user)->authorize('viewAny', GrupoPap::class);

        $isCourseSecretary = $user->hasRole('Secretario do Curso');
        $canSelectAllInstitutions = $isCourseSecretary && $user->instituicao?->tipo === 'instituto';
        $canSelectInstitution = $canSelectAllInstitutions || $user->can('selecionarInstituicao', GrupoPap::class);
        $canSelectAcademicYear = $isCourseSecretary || $user->can('selecionarAnoLectivo', GrupoPap::class);
        $availableInstitutions = $this->listarGruposPapService->instituicoesPAP($user);
        $defaultInstitution = $canSelectAllInstitutions
            ? 'todas'
            : (string) ($user->instituicao_id ?? '');
        $institutionOptions = $availableInstitutions->pluck('id')->map(fn ($id): string => (string) $id)->all();

        if ($canSelectAllInstitutions) {
            $institutionOptions[] = 'todas';
        }

        $institutionId = $canSelectInstitution
            ? (string) $request->input('instituicao_id', $defaultInstitution)
            : $defaultInstitution;
        $institutionFilter = $institutionId === 'todas' || $institutionId === ''
            ? null
            : $institutionId;

        $courses = $this->listarGruposPapService->cursosTutelados($user, $institutionFilter);
        $courseOptions = $this->listarGruposPapService->opcoesFiltroCurso($courses);
        $academicYears = $canSelectAcademicYear
            ? AnoLectivo::query()->orderByDesc('data_inicio')->get(['id', 'nome'])
            : collect();
        $defaultAcademicYear = $this->anoLectivoResolverService->obterAnoLectivoDefault();
        $academicYearOptions = $academicYears->pluck('id')->map(fn ($id): string => (string) $id)->all();
        $academicYearOptions[] = 'todos';

        $statusOptions = $tipo === 'temas'
            ? array_values(TemaPapStatus::options())
            : array_values(TrabalhoPapStatus::options());
        $validStatuses = array_column($statusOptions, 'value');

        $validated = $request->validate([
            'fila' => ['nullable', 'string', Rule::in(['a-tratar', 'aguarda-aluno', 'concluidos', 'todos'])],
            'status' => ['nullable', 'string', Rule::in([...$validStatuses, 'todos'])],
            'search' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1'],
            'instituicao_id' => $canSelectInstitution
                ? ['nullable', 'string', Rule::in($institutionOptions)]
                : ['nullable', 'string'],
            'curso_id' => ['nullable', 'string', Rule::in([...$courseOptions->pluck('id')->map(fn ($id): string => (string) $id)->all(), 'todos'])],
            'ano_lectivo_id' => $canSelectAcademicYear
                ? ['nullable', 'string', Rule::in($academicYearOptions)]
                : ['nullable', 'string'],
        ]);

        $fila = $validated['fila'] ?? 'a-tratar';
        $status = ($validated['status'] ?? 'todos') === 'todos'
            ? null
            : $validated['status'];
        $search = filled($validated['search'] ?? null) ? trim($validated['search']) : null;
        $courseId = ($validated['curso_id'] ?? 'todos') === 'todos'
            ? null
            : $validated['curso_id'];
        $academicYearValue = $canSelectAcademicYear
            ? ($validated['ano_lectivo_id'] ?? ($defaultAcademicYear ?? 'todos'))
            : ($defaultAcademicYear ?? 'todos');
        $academicYearFilter = $academicYearValue === 'todos' ? null : $academicYearValue;
        $page = (int) ($validated['page'] ?? 1);

        $items = $this->listarItensFilaPapService->listar(
            user: $user,
            tipo: $tipo,
            fila: $fila,
            status: $status,
            search: $search,
            anoLectivoId: $academicYearFilter,
            instituicaoId: $institutionFilter,
            cursoId: $courseId,
        );

        $perPage = 15;
        $paginatedItems = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $paginatedItems->withQueryString();

        return Inertia::render('tenant/pap/filas/index', [
            'tipo' => $tipo,
            'items' => $paginatedItems,
            'instituicoes' => $availableInstitutions,
            'cursosFiltro' => $courseOptions,
            'anosLectivos' => $academicYears,
            'filaOptions' => [
                ['value' => 'a-tratar', 'label' => 'A tratar'],
                ['value' => 'aguarda-aluno', 'label' => 'A aguardar aluno'],
                ['value' => 'concluidos', 'label' => 'Concluídos'],
                ['value' => 'todos', 'label' => 'Todos'],
            ],
            'statusOptions' => $statusOptions,
            'filters' => [
                'fila' => $fila,
                'status' => $validated['status'] ?? 'todos',
                'search' => $search ?? '',
                'instituicao_id' => $institutionId,
                'curso_id' => $courseId ?? 'todos',
                'ano_lectivo_id' => $academicYearValue,
            ],
            'can' => [
                'selecionarInstituicao' => $canSelectInstitution,
                'selecionarTodasInstituicoes' => $canSelectAllInstitutions,
                'selecionarAnoLectivo' => $canSelectAcademicYear,
            ],
        ]);
    }
}
