<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens de relatórios e desempenho por perfil.
 */
final class GrupoMenuRelatorios
{
    /**
     * Cria o grupo Relatórios com os destinos específicos de cada perfil.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Relatórios não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;

        return new GrupoMenu('Relatórios', [
            new ItemMenu(
                key: 'relatorios',
                title: 'Relatórios',
                shortTitle: 'Relatórios',
                href: route('tenant.dashboard.relatorios.index'),
                icon: 'BarChart3',
                can: fn () => ! $user->hasRole(['Aluno', 'Professor']),
            ),
            new ItemMenu(
                key: 'meu-desempenho',
                title: 'Meu Desempenho',
                shortTitle: 'Desempenho',
                href: route('tenant.dashboard.professor.desempenho'),
                icon: 'ChartLine',
                can: fn () => $user->hasRole('Professor'),
            ),
            new ItemMenu(
                key: 'meu-desempenho-aluno',
                title: 'Meu Desempenho',
                shortTitle: 'Desempenho',
                href: route('tenant.dashboard.aluno.desempenho'),
                icon: 'ChartPie',
                can: fn () => $user->hasRole('Aluno'),
            ),
        ]);
    }
}
