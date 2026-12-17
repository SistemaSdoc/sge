<?php

namespace App\Services\Tenant\Pap\Consultas;

use App\Enums\TemaPapStatus;
use App\Enums\TrabalhoPapStatus;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use App\Services\Tenant\AnoLectivo\AnoLectivoResolverService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class PrepararListagemPapService
{
    public function __construct(
        private readonly AnoLectivoResolverService $anoLectivoResolverService,
        private readonly ListarGruposPapService $listarGruposPapService,
        private readonly ListarItensFilaPapService $listarItensFilaPapService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function preparar(Request $request, User $user, string $tipo): array
    {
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

        $statusOptions = match ($tipo) {
            'temas' => array_values(TemaPapStatus::options()),
            'trabalhos' => array_values(TrabalhoPapStatus::options()),
            default => throw new InvalidArgumentException("Tipo de listagem PAP inválido: {$tipo}"),
        };
        $validStatuses = array_column($statusOptions, 'value');

        $validated = $request->validate([
            'fila' => ['nullable', 'string', Rule::in(['a-tratar', 'aguarda-aluno', 'concluidos', 'todos'])],
            'status' => ['nullable', 'string', Rule::in([...$validStatuses, 'todos'])],
            'search' => ['nullable', 'string', 'max:120'],
            'page' => ['nullable', 'integer', 'min:1'],
            'turma_id' => ['nullable', 'string'],
            'tutor_id' => ['nullable', 'string'],
            'instituicao_id' => $canSelectInstitution
                ? ['nullable', 'string', Rule::in($institutionOptions)]
                : ['nullable', 'string'],
            'curso_id' => ['nullable', 'string', Rule::in([...$courseOptions->pluck('id')->map(fn ($id): string => (string) $id)->all(), 'todos'])],
            'ano_lectivo_id' => $canSelectAcademicYear
                ? ['nullable', 'string', Rule::in($academicYearOptions)]
                : ['nullable', 'string'],
        ]);

        $fila = $validated['fila'] ?? 'todos';
        $status = ($validated['status'] ?? 'todos') === 'todos'
            ? null
            : $validated['status'];
        $search = filled($validated['search'] ?? null) ? trim($validated['search']) : null;
        $courseId = ($validated['curso_id'] ?? 'todos') === 'todos'
            ? null
            : $validated['curso_id'];
        $turmaId = ($validated['turma_id'] ?? 'todas') === 'todas'
            ? null
            : $validated['turma_id'];
        $tutorId = ($validated['tutor_id'] ?? 'todos') === 'todos'
            ? null
            : $validated['tutor_id'];
        $academicYearValue = $canSelectAcademicYear
            ? ($validated['ano_lectivo_id'] ?? ($defaultAcademicYear ?? 'todos'))
            : ($defaultAcademicYear ?? 'todos');
        $academicYearFilter = $academicYearValue === 'todos' ? null : $academicYearValue;
        $page = (int) ($validated['page'] ?? 1);

        $listagem = $this->listarItensFilaPapService->listar(
            user: $user,
            tipo: $tipo,
            fila: $fila,
            status: $status,
            search: $search,
            anoLectivoId: $academicYearFilter,
            instituicaoId: $institutionFilter,
            cursoId: $courseId,
            turmaId: $turmaId,
            tutorId: $tutorId,
        );

        $perPage = 15;
        $paginatedItems = new LengthAwarePaginator(
            $listagem['items']->forPage($page, $perPage)->values(),
            $listagem['items']->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $paginatedItems->withQueryString();

        $emptyReason = null;

        if ($listagem['items']->isEmpty()) {
            $emptyReason = match (true) {
                $listagem['totalDisponivel'] === 0 => 'sem-dados',
                $search !== null && $listagem['totalPesquisa'] === 0 => 'pesquisa',
                $fila !== 'todos' && $status === null && $turmaId === null && $tutorId === null => 'fila',
                default => 'filtros',
            };
        } elseif ($paginatedItems->getCollection()->isEmpty()) {
            $emptyReason = 'pagina';
        }

        return [
            'tipo' => $tipo,
            'items' => $paginatedItems,
            'emptyReason' => $emptyReason,
            'instituicoes' => $availableInstitutions,
            'cursosFiltro' => $courseOptions,
            'anosLectivos' => $academicYears,
            'turmasFiltro' => $listagem['turmasFiltro'],
            'tutoresFiltro' => $listagem['tutoresFiltro'],
            'statusOptions' => $statusOptions,
            'filters' => [
                'fila' => $fila,
                'status' => $validated['status'] ?? 'todos',
                'search' => $search ?? '',
                'turma_id' => $turmaId ?? 'todas',
                'tutor_id' => $tutorId ?? 'todos',
                'instituicao_id' => $institutionId,
                'curso_id' => $courseId ?? 'todos',
                'ano_lectivo_id' => $academicYearValue,
            ],
            'can' => [
                'selecionarInstituicao' => $canSelectInstitution,
                'selecionarTodasInstituicoes' => $canSelectAllInstitutions,
                'selecionarAnoLectivo' => $canSelectAcademicYear,
            ],
        ];
    }
}
