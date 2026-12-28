<?php

namespace App\Http\Resources\Tenant\Pap\Grupo;

use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

class GrupoPapListagemResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Apresenta os grupos PAP na listagem principal.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = Auth::guard('tenant')->user();
        $isReadOnlyCourseSecretary = $user->hasRole('Secretario do Curso');
        $cursoClasseTurno = $this->turma?->cursoClasseTurno;
        $cursoClasse = $cursoClasseTurno?->cursoClasse;
        $cursoTutelado = $cursoClasse?->cursoTutelado;
        $instituicaoCurso = $cursoTutelado?->instituicaoCurso;

        return [
            'id' => $this->id,
            'cross_tenant' => (bool) ($this->cross_tenant ?? false),
            'nome_grupo' => $this->nome_grupo,
            'tema_grupo' => $this->tema_grupo,
            'estudo_caso' => $this->estudo_caso,
            'nota_final' => $this->nota_final,
            'data_defesa' => $this->data_defesa,
            'professor' => $this->professor ? [
                'id' => $this->professor->id,
                'user_id' => $this->professor->user_id,
                'is_current_user' => $user?->is($this->professor->user),
                'can_view' => $user?->can('view', $this->professor),
                'nome' => $this->professor->user?->nome,
            ] : null,
            'instituicao' => [
                'id' => $instituicaoCurso?->instituicao?->id,
                'nome' => $instituicaoCurso?->instituicao?->nome,
            ],
            'cursoTutelado' => [
                'id' => $cursoTutelado?->id,
                'nome' => $instituicaoCurso?->curso?->nome,
            ],
            'cursoClasse' => [
                'id' => $cursoClasse?->id,
                'nome' => $cursoClasse?->classe?->nome,
            ],
            'cursoClasseTurno' => [
                'id' => $cursoClasseTurno?->id,
                'nome' => $cursoClasseTurno?->turno?->nome,
            ],
            'turma' => [
                'id' => $this->turma?->id,
                'nome' => $this->turma?->nome,
            ],
            'num_elementos' => $this->elementos->count(),
            'elementos' => $this->elementos->map(fn ($el) => [
                'id' => $el->aluno->id,
                'user_id' => $el->aluno->user_id,
                'is_current_user' => $user?->is($el->aluno->user),
                'can_view' => $user?->can('view', $el->aluno),
                'nome' => $el->aluno?->inscricao?->candidato?->nome,
                'avatar' => $el->aluno?->user?->avatar_url,
            ])->filter(fn ($el) => $el['nome'])->values(),
            'can' => [
                'view' => $user->can('view', $this->resource),
                'update' => ! $isReadOnlyCourseSecretary && $user->can('update', $this->resource),
                'delete' => ! $isReadOnlyCourseSecretary && $user->can('delete', $this->resource),
                'definirData' => ! $isReadOnlyCourseSecretary && $user->can('definirData', $this->resource),
            ],
        ];
    }
}
