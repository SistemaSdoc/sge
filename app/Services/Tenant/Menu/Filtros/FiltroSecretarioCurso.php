<?php

namespace App\Services\Tenant\Menu\Filtros;

use App\Models\Tenant\User;

/**
 * Limita os grupos de menu disponíveis ao Secretário do Curso.
 */
final class FiltroSecretarioCurso
{
    /**
     * Identificadores de menu permitidos para o Secretário do Curso.
     *
     * @var list<string>
     */
    private const array ALLOWED_ITEM_KEYS = [
        'dashboard',
        'meus-cursos',
        'grupos-pap',
        'turmas',
        'pautas',
        'inscricoes',
        'alunos',
    ];

    /**
     * Filtra os itens e remove os grupos que ficam vazios.
     *
     * @param  list<array{id: string, label: string, items: list<array<string, mixed>>}>  $menuGroups
     * @param  User  $user  Utilizador cujas permissões determinam o filtro.
     * @return list<array{id: string, label: string, items: list<array<string, mixed>>}>
     */
    public function apply(array $menuGroups, User $user): array
    {
        if (! $user->hasRole('Secretario do Curso')) {
            return $menuGroups;
        }

        $filteredGroups = [];

        foreach ($menuGroups as $group) {
            $group['items'] = array_values(array_filter(
                $group['items'],
                fn (array $item): bool => \in_array(
                    $item['key'],
                    self::ALLOWED_ITEM_KEYS,
                    true,
                ),
            ));

            if ($group['items'] !== []) {
                $filteredGroups[] = $group;
            }
        }

        return $filteredGroups;
    }
}
