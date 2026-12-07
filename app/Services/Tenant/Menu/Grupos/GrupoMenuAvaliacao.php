<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\CalendarioProvaController;
use App\Http\Controllers\Tenant\PlanificacaoController;
use App\Http\Controllers\Tenant\PrazoProvaController;
use App\Http\Controllers\Tenant\SubmissaoProvaController;
use App\Models\Tenant\Planificacao;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens relacionados com avaliação e provas.
 */
final class GrupoMenuAvaliacao
{
    /**
     * Cria o grupo Avaliação com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Avaliação não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Avaliação', [
            new ItemMenu(
                key: 'prazos-provas',
                title: 'Proposta de Provas',
                href: action([PrazoProvaController::class, 'index']),
                icon: 'CalendarCheck',
                can: fn () => $gate->allows('prazo-prova.viewAny'),
            ),

            new ItemMenu(
                key: 'submeter-provas',
                title: 'Submeter Provas',
                href: action([SubmissaoProvaController::class, 'index']),
                icon: 'FileUp',
                can: fn () => $user->hasRole('Professor')
                    && $gate->allows('submissao-prova.viewAny'),
            ),

            new ItemMenu(
                key: 'planificacoes',
                title: 'Planificações',
                href: action([PlanificacaoController::class, 'index']),
                icon: 'NotebookPen',
                can: fn () => $gate->allows('viewAny', Planificacao::class),
            ),

            new ItemMenu(
                key: 'Calendário de Provas',
                title: 'Calendário de Provas',
                href: action([CalendarioProvaController::class, 'index']),
                icon: 'Calendar1',
                can: fn () => $gate->allows('calendario-prova.viewAny')
            ),
        ]);
    }
}
