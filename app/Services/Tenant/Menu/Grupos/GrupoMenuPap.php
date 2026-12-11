<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Models\Tenant\GrupoPap;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens relacionados com os grupos PAP.
 */
final class GrupoMenuPap
{
    /**
     * Cria o grupo PAP com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;
        $grupoPapNavigation = $contexto->grupoPapNavigation;
        $canViewReviewQueues = ! $user->hasRole('Aluno')
            && $gate->allows('viewAny', GrupoPap::class);

        return new GrupoMenu('Prova de Aptidão Profissional', [
            new ItemMenu(
                key: 'grupos-pap',
                title: $grupoPapNavigation['title'],
                shortTitle: 'PAP',
                href: $grupoPapNavigation['href'],
                icon: 'Users',
                can: $grupoPapNavigation['visible']
                    && ($user->hasRole('Aluno')
                        || $user->hasRole('Secretario do Curso')
                        || $gate->allows('viewAny', GrupoPap::class)),
            ),
            new ItemMenu(
                key: 'temas-pap',
                title: 'Temas',
                href: route('tenant.dashboard.pap.temas'),
                icon: 'ClipboardCheck',
                can: $canViewReviewQueues,
            ),
            new ItemMenu(
                key: 'trabalhos-pap',
                title: 'Trabalhos',
                href: route('tenant.dashboard.pap.trabalhos'),
                icon: 'FileText',
                can: $canViewReviewQueues,
            ),
        ], 'pap');
    }
}
