<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\AvisoController;
use App\Http\Controllers\Tenant\NotificacaoController;
use App\Models\Tenant\Aviso;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens de notificações e avisos.
 */
final class GrupoMenuComunicacao
{
    /**
     * Cria o grupo Comunicação com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Comunicação não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        return new GrupoMenu('Comunicação', [
            new ItemMenu(
                key: 'notificacoes',
                title: 'Central de Notificações',
                href: action([NotificacaoController::class, 'index']),
                icon: 'BellDot',
                can: true,
            ),
            new ItemMenu(
                key: 'avisos',
                title: 'Avisos',
                href: action([AvisoController::class, 'index']),
                icon: 'Bell',
                can: fn () => $contexto->gate->allows('viewAny', Aviso::class),
            ),
        ], 'comunicacao');
    }
}
