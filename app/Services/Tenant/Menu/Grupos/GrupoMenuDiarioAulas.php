<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens do diário de aulas para os perfis correspondentes.
 */
final class GrupoMenuDiarioAulas
{
    /**
     * Cria o grupo Diário de Aulas com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Diário de Aulas não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Diário de Aulas', [
            new ItemMenu(
                key: 'minhas-aulas',
                title: 'As minhas aulas',
                shortTitle: 'Aulas',
                href: route('tenant.dashboard.professor.aulas.index'),
                icon: 'BookMarked',
                can: fn () => $user->hasRole('Professor')
                    && $gate->allows('aula.viewAny'),
            ),
            new ItemMenu(
                key: 'sumarios-aluno',
                title: 'Sumários',
                shortTitle: 'Sumários',
                href: route('tenant.dashboard.aulas.index'),
                icon: 'BookOpen',
                can: fn () => $user->hasRole('Aluno')
                    && $gate->allows('aula.viewAny'),
            ),
            new ItemMenu(
                key: 'aulas-direcao',
                title: 'Aulas e Sumários',
                shortTitle: 'Aulas',
                href: route('tenant.dashboard.aulas.index'),
                icon: 'BookOpenCheck',
                can: fn () => $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria', 'Coordenador'])
                    && $gate->allows('aula.viewAny'),
            ),
        ]);
    }
}
