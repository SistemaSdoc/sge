<?php

namespace App\Services\Tenant\GrupoPap;

use App\Models\Tenant\User;

class GrupoPapNavigationService
{
    /**
     * @return array{title: string, href: string, visible: bool}
     */
    public function resolve(?User $user): array
    {
        $indexUrl = route('tenant.dashboard.grupos-pap.index');

        if (! $user?->hasRole('Aluno')) {
            return [
                'title' => 'Grupos para a PAP',
                'href' => $indexUrl,
                'visible' => true,
            ];
        }

        $grupoPap = $user->aluno?->grupoPap()->first();

        if (! $grupoPap) {
            return [
                'title' => 'Meu Grupo PAP',
                'href' => $indexUrl,
                'visible' => false,
            ];
        }

        return [
            'title' => 'Meu Grupo PAP',
            'href' => route('tenant.dashboard.instituicoes.cursos-tutelados.classes.turnos.turmas.pap.show', [
                'grupoPap' => $grupoPap->getKey(),
            ]),
            'visible' => true,
        ];
    }
}
