<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\Nota;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;
use App\Policies\Tenant\PautaPolicy;

class NotaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('notas.viewAny')
            && $user->hasRole('Aluno');
    }

    public function create(User $user, ?TurmaDisciplinaProfessor $tdp = null): bool
    {
        if ($user->hasRole('Secretario do Curso')
            || ! $user->can('notas.create')
            || $user->instituicao_id === null) {
            return false;
        }

        if ($user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])) {
            return true;
        }

        if ($user->hasRole('Professor')) {
            if ($tdp === null) {
                return false;
            }

            // Professor dono da disciplina
            if ($tdp->professor_id === $user->professor?->id) {
                return true;
            }

            // Coordenador do curso tutelado da turma
            $turma = $tdp->turma;
            if ($turma && app(PautaPolicy::class)->isCoordenadorDoCurso($user, $turma)) {
                return true;
            }
        }

        return false;
    }

    public function update(User $user, Nota $nota): bool
    {
        if ($user->hasRole('Secretario do Curso') || ! $user->can('notas.update')) {
            return false;
        }

        $nota->loadMissing('turmaDisciplinaProfessor.professor.user', 'turmaDisciplinaProfessor.turma');

        if ($user->hasAnyRole(['Director', 'Subdirector'])) {
            return $nota->turmaDisciplinaProfessor
                ?->professor
                ?->user
                ?->instituicao_id === $user->instituicao_id;
        }

        if ($nota->turmaDisciplinaProfessor?->professor_id === $user->professor?->id) {
            return true;
        }

        $turma = $nota->turmaDisciplinaProfessor?->turma;
        if ($turma && app(PautaPolicy::class)->isCoordenadorDoCurso($user, $turma)) {
            return true;
        }

        return false;
    }

    public function export(User $user, ?TurmaDisciplinaProfessor $tdp = null): bool
    {
        if ($user->hasRole('Secretario do Curso')
            || ! $user->can('notas.export')
            || $user->instituicao_id === null) {
            return false;
        }

        if ($user->hasAnyRole(['Director', 'Subdirector', 'Secretaria'])) {
            return true;
        }

        if ($user->hasRole('Professor')) {
            if ($tdp === null) {
                return false;
            }

            if ($tdp->professor_id === $user->professor?->id) {
                return true;
            }

            $turma = $tdp->turma;
            if ($turma && app(PautaPolicy::class)->isCoordenadorDoCurso($user, $turma)) {
                return true;
            }
        }

        return false;
    }

    public function delete(User $user, Nota $nota): bool
    {
        return false;
    }

    public function restore(User $user, Nota $nota): bool
    {
        return false;
    }

    public function forceDelete(User $user, Nota $nota): bool
    {
        return false;
    }
}