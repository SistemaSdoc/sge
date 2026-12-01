<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\Colegios\ColegioController;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens de gestão de colégios tutelados.
 */
final class GrupoMenuGestaoColegios
{
    /**
     * Cria o grupo Gestão de Colégios com a respectiva regra de acesso.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Gestão de Colégios não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;

        return new GrupoMenu('Gestão de Colégios', [
            new ItemMenu(
                key: 'colegios',
                title: 'Colégios Tutelados',
                href: (function () use ($user) {
                    $id = $user->instituicao_id;

                    return $id
                        ? action([ColegioController::class, 'index'], ['instituicao' => $id])
                        : '#';
                })(),
                icon: 'Landmark',
                can: fn () => $contexto->gate->allows('colegios.viewAny')
                    && $user->instituicao?->tipo === 'instituto',
            ),
        ]);
    }
}
