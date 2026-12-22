<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\DocumentosController;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens de documentos, pagamentos e relatórios.
 */
final class GrupoMenuDocumentosFinancas
{
    /**
     * Cria o grupo Documentos e Finanças com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador e permissões activos.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Documentos e Finanças', [
            new ItemMenu(
                key: 'documentos-escolares',
                title: 'Documentos Escolares',
                href: action([DocumentosController::class, 'index']),
                icon: 'FileText',
                can: fn () => $gate->allows('documentos.viewAny'),
            ),
            new ItemMenu(
                key: 'meus-pedidos',
                title: 'Meus Pedidos',
                shortTitle: 'Pedidos',
                href: url('/dashboard/solicitacoes-documentos'),
                icon: 'FileText',
                can: fn () => $user->hasRole('Aluno'),
            ),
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
        ], 'documentos');
    }
}
