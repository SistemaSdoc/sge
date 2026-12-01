<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens relacionados com cobranças e pagamentos.
 */
final class GrupoMenuPagamentos
{
    /**
     * Cria o grupo Pagamentos com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Pagamentos não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Pagamentos', [
            new ItemMenu(
                key: 'itens-pagaveis',
                title: 'Emolumentos Escolares',
                href: route('tenant.dashboard.itens-pagaveis.index'),
                icon: 'ReceiptText',
                can: fn () => $gate->allows('itemspagaveis.viewAny'),
            ),
            new ItemMenu(
                key: 'pagamentos',
                title: 'Pagamentos',
                href: route('tenant.dashboard.pagamentos.index'),
                icon: 'CreditCard',
                can: fn () => $gate->allows('pagamentos.viewAny')
                    && $user->instituicao?->tipo === 'colegio',
            ),
        ]);
    }
}
