<?php

namespace App\Policies\Tenant;

use App\Models\Central\CursoTuteladoShared;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\PautaStatus;
use App\Models\Tenant\Turma;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;

class PautaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pautas.viewAny')
            && $user->instituicao_id !== null
            && (! $user->hasRole('Secretario do Curso') || $user->cursosSecretariados()->exists());
    }

    public function viewAnyCurso(User $user, CursoTutelado $cursoTutelado): bool
    {
        if (! $user->can('pautas.viewAny') || $user->instituicao_id === null) {
            return false;
        }

        if ($user->hasRole('Secretario do Curso')) {
            return $cursoTutelado->secretarios()->whereKey($user->getKey())->exists();
        }

        if ($this->isCoordenadorDoCurso($user, $cursoTutelado)) {
            return true;
        }

        if (! $this->pertenceAInstituicaoCurso($user, $cursoTutelado)) {
            return false;
        }

        return ! $user->hasRole('Professor')
            || $this->professorAssociadoAoCurso($user, $cursoTutelado);
    }

    public function view(User $user, Turma $turma): bool
    {
        if (! $user->can('pautas.view') || $user->instituicao_id === null) {
            return false;
        }

        if ($user->hasRole('Secretario do Curso')) {
            return $turma->cursoClasseTurno?->cursoClasse?->cursoTutelado?->secretarios()
                ->whereKey($user->getKey())
                ->exists() ?? false;
        }

        if ($this->isCoordenadorDoCurso($user, $turma)) {
            return true;
        }

        if (! $this->pertenceAInstituicao($user, $turma)
            && ! $this->isTutorDoCurso($user, $turma)) {
            return false;
        }

        if ($user->hasAnyRole(['Director', 'Subdirector'])) {
            return $this->todosTdpsSubmetidosAoDirector($turma);
        }

        return ! $user->hasRole('Professor') || $this->isProfessorDaTurma($user, $turma);
    }

    /**
     * Exportação: o Director/Subdirector pode exportar SEMPRE qualquer pauta
     * da sua instituição (ou do curso que tutela), independentemente do estado
     * de submissão. Professor/Coordenador/Secretário seguem a regra de view().
     */
    public function export(User $user, Turma $turma): bool
    {
        if (! $user->can('pautas.view') || $user->instituicao_id === null) {
            return false;
        }

        if ($user->hasAnyRole(['Director', 'Subdirector'])) {
            return $this->pertenceAInstituicao($user, $turma)
                || $this->isTutorDoCurso($user, $turma);
        }

        return $this->view($user, $turma);
    }

    private function todosTdpsSubmetidosAoDirector(Turma $turma): bool
    {
        $tdpIds = TurmaDisciplinaProfessor::query()
            ->where('turma_id', $turma->id)
            ->pluck('id');

        if ($tdpIds->isEmpty()) {
            return false;
        }

        $finalizadas = PautaStatus::query()
            ->whereIn('turma_disciplina_professor_id', $tdpIds)
            ->where('status', 'finalizada')
            ->count();

        if ($finalizadas === 0) {
            return false;
        }

        $submetidas = PautaStatus::query()
            ->whereIn('turma_disciplina_professor_id', $tdpIds)
            ->where('status', 'finalizada')
            ->whereNotNull('submetida_director_em')
            ->count();

        return $finalizadas === $submetidas;
    }

    private function pertenceAInstituicaoCurso(User $user, CursoTutelado $cursoTutelado): bool
    {
        $cursoTutelado->loadMissing('instituicaoCurso');

        if ($cursoTutelado->instituicaoCurso?->instituicao_id === $user->instituicao_id) {
            return true;
        }

        if ($cursoTutelado->instituicao_tutora_id === $user->instituicao_id) {
            return true;
        }

        return $this->isTutorDoCurso($user, $cursoTutelado);
    }

    private function isTutorDoCurso(User $user, CursoTutelado|Turma $resource): bool
    {
        $cursoTutelado = $resource instanceof Turma
            ? $resource->cursoClasseTurno?->cursoClasse?->cursoTutelado
            : $resource;

        $sharedId = $cursoTutelado?->curso_tutelado_shared_id;

        return $sharedId !== null
            && CursoTuteladoShared::query()
                ->whereKey($sharedId)
                ->where('tenant_tutor_id', tenancy()->tenant->getTenantKey())
                ->where('status', 'activo')
                ->exists();
    }

    private function professorAssociadoAoCurso(User $user, CursoTutelado $cursoTutelado): bool
    {
        $professor = $user->professor;

        if (! $professor) {
            return false;
        }

        return $cursoTutelado->professores()
            ->where('professor_id', $professor->id)
            ->exists();
    }

    public function isCoordenadorDoCurso(User $user, CursoTutelado|Turma $resource): bool
    {
        $cursoTutelado = $resource instanceof Turma
            ? $resource->cursoClasseTurno?->cursoClasse?->cursoTutelado
            : $resource;
        $professorId = $user->professor?->id;

        return $professorId !== null
            && $cursoTutelado?->professores()
                ->where('professor_id', $professorId)
                ->wherePivot('coordenador', true)
                ->exists();
    }

    private function instituicaoId(Turma $turma): ?string
    {
        $turma->loadMissing('cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso');

        return $turma->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado
            ?->instituicaoCurso
            ?->instituicao_id;
    }

    private function pertenceAInstituicao(User $user, Turma $turma): bool
    {
        return $this->instituicaoId($turma) === $user->instituicao_id;
    }

    private function isProfessorDaTurma(User $user, Turma $turma): bool
    {
        $professor = $user->professor;

        if (! $professor) {
            return false;
        }

        return $turma->professores()
            ->where('professor_id', $professor->id)
            ->exists();
    }
}