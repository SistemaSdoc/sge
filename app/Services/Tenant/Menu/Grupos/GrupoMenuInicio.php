<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói o destino principal da navegação tenant.
 */
final class GrupoMenuInicio
{
    /**
     * Cria o grupo Início.
     *
     * @param  ContextoMenuInstituicao  $contexto  Contexto partilhado da navegação.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        return new GrupoMenu('Dashboard ', [
            new ItemMenu(
                key: 'dashboard',
                title: 'Dashboard',
                shortTitle: 'Dashboard',
                href: route('tenant.dashboard'),
                icon: 'LayoutGrid',
                can: true,
            ),
        ], 'inicio');
    }
}
