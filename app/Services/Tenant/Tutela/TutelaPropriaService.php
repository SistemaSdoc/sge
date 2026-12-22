<?php

namespace App\Services\Tenant\Tutela;

use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\SolicitacaoDocumento;
use App\Enums\TipoDocumentoCodigo;
use App\Models\Tenant\User;
use Illuminate\Database\Eloquent\Builder;

class TutelaPropriaService
{
    public function idsCursosPropriosDaInstituicao(string $instituicaoId): array
    {
        return CursoTutelado::query()
            ->where('tipo_tutela', 'propria')
            ->whereHas(
                'instituicaoCurso',
                fn (Builder $query) => $query->where('instituicao_id', $instituicaoId),
            )
            ->pluck('id')
            ->all();
    }

    public function instituicaoTemTutelaPropria(User $user): bool
    {
        if ($user->instituicao?->tipo !== 'colegio') {
            return false;
        }

        return $this->idsCursosPropriosDaInstituicao((string) $user->instituicao_id) !== [];
    }

    public function instituicaoECursoTemTutelaPropria(string $instituicaoId, string $cursoTuteladoId): bool
    {
        return CursoTutelado::query()
            ->whereKey($cursoTuteladoId)
            ->where('tipo_tutela', 'propria')
            ->whereHas(
                'instituicaoCurso',
                fn (Builder $query) => $query->where('instituicao_id', $instituicaoId),
            )
            ->exists();
    }

    public function instituicaoTemDeclaracaoComNotasPropria(string $instituicaoId): bool
    {
        return $this->instituicaoTemCursoProprioPeloCodigo($instituicaoId);
    }

    public function cursoTemTutelaPropria(?CursoTutelado $cursoTutelado): bool
    {
        return $cursoTutelado?->tipo_tutela === 'propria';
    }

    private function instituicaoTemCursoProprioPeloCodigo(string $instituicaoId): bool
    {
        return CursoTutelado::query()
            ->where('tipo_tutela', 'propria')
            ->whereHas(
                'instituicaoCurso',
                fn (Builder $query) => $query->where('instituicao_id', $instituicaoId),
            )
            ->exists();
    }

    public function solicitacaoTemTutelaPropria(SolicitacaoDocumento $solicitacao): bool
    {
        if (filled($solicitacao->curso_tutelado_shared_id)) {
            return false;
        }

        if ($solicitacao->cursoTutelado) {
            return $this->cursoTemTutelaPropria($solicitacao->cursoTutelado);
        }

        if ($solicitacao->aluno) {
            $cursoTutelado = $solicitacao->aluno
                ->turmaActual()
                ->first()
                ?->cursoClasseTurno
                ?->cursoClasse
                ?->cursoTutelado;

            return $this->cursoTemTutelaPropria($cursoTutelado);
        }

        return false;
    }
}
