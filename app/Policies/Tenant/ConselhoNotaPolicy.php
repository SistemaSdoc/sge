<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\ConselhoNotaDecisao;
use App\Models\Tenant\Nota;
use App\Models\Tenant\TurmaDisciplinaProfessor;
use App\Models\Tenant\User;

class ConselhoNotaPolicy
{
    /**
     * O Conselho não concede acesso ao SuperAdmin,
     * Secretaria, Professor ou Aluno.
     */
    private function isAuthorizedRole(User $user): bool
    {
        if ($user->hasRole('SuperAdmin')) {
            return false;
        }

        return $user->hasAnyRole([
            'Director',
            'Subdirector',
            'Coordenador',
        ]);
    }

    /**
     * Valida o acesso institucional de Director/Subdirector
     * ou a coordenação efectiva do curso.
     */
    private function canAccessRelation(
        User $user,
        TurmaDisciplinaProfessor $relacao
    ): bool {
        if (! $this->isAuthorizedRole($user)) {
            return false;
        }

        $relacao->loadMissing(
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso'
        );

        $cursoTutelado = $relacao->turma
            ?->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado;

        if (! $cursoTutelado) {
            return false;
        }

        if ($user->hasAnyRole(['Director', 'Subdirector'])) {
            return $user->instituicao_id !== null
                && (string) $cursoTutelado->instituicaoCurso?->instituicao_id
                    === (string) $user->instituicao_id;
        }

        if ($user->hasRole('Coordenador')) {
            $professorId = $user->professor?->id;

            return $professorId !== null
                && $cursoTutelado->professores()
                    ->whereKey($professorId)
                    ->wherePivot('coordenador', true)
                    ->exists();
        }

        return false;
    }

    public function viewAny(User $user): bool
    {
        if (! $this->isAuthorizedRole($user)) {
            return false;
        }

        if ($user->hasAnyRole(['Director', 'Subdirector'])) {
            return $user->instituicao_id !== null;
        }

        if ($user->hasRole('Coordenador')) {
            $professorId = $user->professor?->id;

            return $professorId !== null
                && $user->professor
                    ->cursosTutelados()
                    ->wherePivot('coordenador', true)
                    ->exists();
        }

        return false;
    }

    public function view(
        User $user,
        ConselhoNotaDecisao $decisao
    ): bool {
        $decisao->loadMissing('turmaDisciplinaProfessor');

        $relacao = $decisao->turmaDisciplinaProfessor;

        return $relacao !== null
            && $this->canAccessRelation($user, $relacao);
    }

    public function approve(User $user, Nota $nota): bool
    {
        $nota->loadMissing('turmaDisciplinaProfessor');

        $relacao = $nota->turmaDisciplinaProfessor;

        return $relacao !== null
            && $this->canAccessRelation($user, $relacao);
    }

    public function reverse(
        User $user,
        ConselhoNotaDecisao $decisao
    ): bool {
        return $this->view($user, $decisao)
            && $decisao->tipo === 'alteracao';
    }
}
