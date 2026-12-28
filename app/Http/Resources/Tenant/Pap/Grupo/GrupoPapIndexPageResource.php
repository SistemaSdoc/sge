<?php

namespace App\Http\Resources\Tenant\Pap\Grupo;

use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GrupoPapIndexPageResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Prepara todos os dados da página principal de grupos PAP.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource['user'];
        $instituicao = $user->instituicao;
        $isReadOnlyCourseSecretary = $user->hasRole('Secretario do Curso');
        $instituicaoIdFiltro = $this->resource['instituicaoIdFiltro'];
        $cursoIdFiltro = $this->resource['cursoIdFiltro'];
        $anoLectivoId = $this->resource['anoLectivoId'];
        $paginador = $this->resource['grupos'];
        $turmaIdFiltro = $request->input('turma_id');
        $tutorIdFiltro = $request->input('tutor_id');

        return [
            'instituicao' => [
                'id' => $instituicao->id,
                'nome' => $instituicao->nome,
            ],
            'instituicoes' => $this->resource['instituicoes'],
            'cursosTutelados' => $this->resource['cursosTutelados'],
            'cursosFiltro' => $this->resource['cursosFiltro'],
            'turmasFiltro' => $this->resource['turmasFiltro'],
            'tutoresFiltro' => $this->resource['tutoresFiltro'],
            'gruposPap' => [
                'current_page' => $paginador->currentPage(),
                'data' => GrupoPapListagemResource::collection($paginador->getCollection())->resolve($request),
                'from' => $paginador->firstItem(),
                'last_page' => $paginador->lastPage(),
                'per_page' => $paginador->perPage(),
                'resumo' => $this->resource['gruposResumo'],
                'to' => $paginador->lastItem(),
                'total' => $paginador->total(),
                'emptyReason' => $this->resource['emptyReason'],
            ],
            'anoLectivoId' => $anoLectivoId,
            'anosLectivos' => $this->resource['anosLectivos'],
            'filters' => [
                'search' => $this->resource['search'],
                'instituicao_id' => (string) ($instituicaoIdFiltro ?? ''),
                'curso_id' => (string) ($cursoIdFiltro ?? ''),
                'ano_lectivo_id' => (string) ($anoLectivoId ?? ''),
                'turma_id' => is_scalar($turmaIdFiltro) ? (string) $turmaIdFiltro : '',
                'tutor_id' => is_scalar($tutorIdFiltro) ? (string) $tutorIdFiltro : '',
                'sem_tutor' => $request->boolean('sem_tutor'),
                'sem_projeto' => $request->boolean('sem_projeto'),
                'prontos_para_defesa' => $request->boolean('prontos_para_defesa'),
            ],
            'can' => [
                'create' => ! $isReadOnlyCourseSecretary && $user->can('create', GrupoPap::class),
                'selecionarInstituicao' => ($isReadOnlyCourseSecretary && $instituicao?->tipo === 'instituto')
                    || $user->can('selecionarInstituicao', GrupoPap::class),
                'selecionarTodasInstituicoes' => $isReadOnlyCourseSecretary
                    && $instituicao?->tipo === 'instituto',
                'selecionarAnoLectivo' => $isReadOnlyCourseSecretary
                    || $user->can('selecionarAnoLectivo', GrupoPap::class),
            ],
        ];
    }
}
