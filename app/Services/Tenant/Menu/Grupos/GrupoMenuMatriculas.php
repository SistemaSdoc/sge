<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\InscricaoController;
use App\Models\Tenant\Inscricao;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens relacionados com matrículas.
 */
final class GrupoMenuMatriculas
{
    /**
     * Cria o grupo Matrículas com a respectiva regra de acesso.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Matrículas não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        return new GrupoMenu('Matrículas', [
            new ItemMenu(
                key: 'inscricoes',
                title: 'Matrículas',
                shortTitle: 'Matrículas',
                href: action([InscricaoController::class, 'index']),
                icon: 'ClipboardList',
                can: fn () => $contexto->gate->allows('viewAny', Inscricao::class),
            ),
        ]);
    }
}
