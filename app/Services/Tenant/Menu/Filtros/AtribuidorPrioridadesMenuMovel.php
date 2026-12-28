<?php

namespace App\Services\Tenant\Menu\Filtros;

use App\Models\Tenant\User;

/**
 * Acrescenta prioridades de navegação móvel conforme o perfil do utilizador.
 */
final class AtribuidorPrioridadesMenuMovel
{
    /**
     * Prioridades dos quatro destinos móveis por perfil.
     *
     * @var array<string, array<string, int>>
     */
    private const array PRIORITIES_BY_ROLE = [
        'Director' => [
            'dashboard' => 1,
            'turmas' => 2,
            'pautas' => 3,
            'grupos-pap' => 4,
        ],
        'Subdirector' => [
            'dashboard' => 1,
            'turmas' => 2,
            'pautas' => 3,
            'relatorios' => 4,
        ],
        'Coordenador' => [
            'dashboard' => 1,
            'turmas' => 2,
            'pautas' => 3,
            'relatorios' => 4,
        ],
        'Secretaria' => [
            'dashboard' => 1,
            'inscricoes' => 2,
            'turmas' => 3,
            'pautas' => 4,
        ],
        'Secretario do Curso' => [
            'dashboard' => 1,
            'turmas' => 2,
            'pautas' => 3,
            'inscricoes' => 4,
        ],
        'Professor' => [
            'dashboard' => 1,
            'turmas' => 2,
            'minhas-aulas' => 3,
            'grupos-pap' => 4,
        ],
        'Aluno' => [
            'dashboard' => 1,
            'minhas-notas' => 2,
            'horarios' => 3,
            'grupos-pap' => 4,
        ],
    ];

    /**
     * Ordem de precedência quando o utilizador tem vários perfis mapeados.
     *
     * @var list<string>
     */
    private const array ROLE_PRECEDENCE = [
        'Director',
        'Subdirector',
        'Coordenador',
        'Secretaria',
        'Secretario do Curso',
        'Professor',
        'Aluno',
    ];

    /**
     * Aplica metadados mobile aos itens já visíveis e filtrados.
     *
     * O SuperAdmin e os perfis sem prioridades configuradas mantêm os grupos
     * sem metadados móveis.
     *
     * @param  list<array{id: string, label: string, items: list<array<string, mixed>>}>  $menuGroups
     * @param  User  $user  Utilizador cujo perfil determina as prioridades.
     * @return list<array{id: string, label: string, items: list<array<string, mixed>>}>
     */
    public function apply(array $menuGroups, User $user): array
    {
        if ($user->isSuperAdmin()) {
            return $menuGroups;
        }

        $priorities = $this->prioritiesFor($user);

        if ($priorities === null) {
            return $menuGroups;
        }

        foreach ($menuGroups as &$group) {
            foreach ($group['items'] as &$item) {
                if (isset($priorities[$item['key']])) {
                    $item['mobile_priority'] = $priorities[$item['key']];
                }
            }

            unset($item);
        }

        unset($group);

        return $menuGroups;
    }

    /**
     * Obtém o mapa de prioridades do primeiro perfil aplicável.
     *
     * @param  User  $user  Utilizador cujos perfis são consultados.
     * @return array<string, int>|null
     */
    private function prioritiesFor(User $user): ?array
    {
        foreach (self::ROLE_PRECEDENCE as $role) {
            if ($user->hasRole($role)) {
                return self::PRIORITIES_BY_ROLE[$role];
            }
        }

        return null;
    }
}
