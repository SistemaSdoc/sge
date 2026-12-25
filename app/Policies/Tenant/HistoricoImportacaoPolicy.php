<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\Turma;
use App\Models\Tenant\User;

class HistoricoImportacaoPolicy
{
    /**
     * Verifica se o utilizador pode aceder ao módulo.
     */
    public function manage(User $user, ?Turma $turma = null): bool
    {
        // Aluno nunca pode gerir importações históricas.
        if ($user->aluno()->exists() || $user->hasRole('Aluno')) {
            return false;
        }

        // SuperAdmin é autorizado pelo Gate::before existente.
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $user->can('historico.manage')) {
            return false;
        }

        // Apenas os perfis expressamente autorizados.
        $isAdministrative = $user->hasAnyRole([
            'Director',
            'Subdirector',
            'Secretaria',
        ]);

        $isCourseSecretary = $user->hasRole('Secretario do Curso');

        $isCoordinator = $user->hasRole('Coordenador');

        if (! $isAdministrative && ! $isCourseSecretary && ! $isCoordinator) {
            return false;
        }

        // Sem turma, valida apenas o acesso geral ao módulo.
        if (! $turma) {
            return true;
        }

        $cursoTutelado = $turma->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado;

        if (! $cursoTutelado) {
            return false;
        }

        // Director, Subdirector e Secretaria:
        // apenas turmas da sua instituição.
        if ($isAdministrative) {
            $instituicaoId = $cursoTutelado
                ->instituicaoCurso
                ?->instituicao_id;

            return $instituicaoId !== null
                && $instituicaoId === $user->instituicao_id;
        }

        // Secretário do Curso:
        // precisa estar associado ao curso da turma.
        if ($isCourseSecretary) {
            return $cursoTutelado->secretarios()
                ->whereKey($user->getKey())
                ->exists();
        }

        // Coordenador:
        // precisa ser professor coordenador daquele curso.
        if ($isCoordinator) {
            $professorId = $user->professor?->getKey();

            return $professorId !== null
                && $cursoTutelado->professores()
                    ->where('professor_id', $professorId)
                    ->wherePivot('coordenador', true)
                    ->exists();
        }

        return false;
    }
}
