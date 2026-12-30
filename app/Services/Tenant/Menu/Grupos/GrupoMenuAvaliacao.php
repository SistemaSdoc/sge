<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\CalendarioProvaController;
use App\Http\Controllers\Tenant\ConselhoNotaController;
use App\Http\Controllers\Tenant\LancarNotasController;
use App\Http\Controllers\Tenant\NotaAlunoController;
use App\Http\Controllers\Tenant\PautaController;
use App\Http\Controllers\Tenant\PrazoProvaController;
use App\Http\Controllers\Tenant\RegraAvaliacaoController;
use App\Http\Controllers\Tenant\SolicitacaoEdicaoPautaController;
use App\Http\Controllers\Tenant\SubmissaoProvaController;
use App\Models\Tenant\Nota;
use App\Models\Tenant\RegraAvaliacao;
use App\Models\Tenant\SolicitacaoEdicaoPauta;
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
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Avaliação', [
            new ItemMenu(
                key: 'pautas',
                title: 'Pautas',
                href: action([PautaController::class, 'index']),
                icon: 'FileText',
                can: fn () => $gate->allows('pauta.viewAny'),
            ),
            new ItemMenu(
                key: 'conselho-notas',
                title: 'Conselho de Notas',
                href: action([ConselhoNotaController::class, 'index']),
                icon: 'Scale',
                can: fn () => $gate->allows('conselhoNotas.viewAny'),
            ),
            new ItemMenu(
                key: 'solicitacao-lancamento-notas',
                title: 'Solicitações de Lançamentos',
                href: action([SolicitacaoEdicaoPautaController::class, 'index']),
                icon: 'ClipboardPen',
                can: fn () => $gate->allows('viewAny', SolicitacaoEdicaoPauta::class),
            ),
            new ItemMenu(
                key: 'submeter-provas',
                title: 'Propostas de Provas',
                href: action([SubmissaoProvaController::class, 'index']),
                icon: 'FileUp',
                can: fn () => $user->hasRole('Professor')
                    && $gate->allows('submissao-prova.viewAny'),
            ),
            new ItemMenu(
                key: 'Calendário de Provas',
                title: 'Calendário de Provas',
                href: action([CalendarioProvaController::class, 'index']),
                icon: 'Calendar1',
                can: fn () => $gate->allows('calendario-prova.viewAny'),
            ),
            new ItemMenu(
                key: 'regras-avaliacao',
                title: 'Regras de Avaliação',
                href: action([RegraAvaliacaoController::class, 'index']),
                icon: 'Scale',
                can: fn () => $gate->allows('viewAny', RegraAvaliacao::class),
            ),
            new ItemMenu(
                key: 'prazos-provas',
                title: 'Proposta de Provas',
                href: action([PrazoProvaController::class, 'index']),
                icon: 'CalendarCheck',
                can: fn () => $gate->allows('prazo-prova.viewAny'),
            ),
            new ItemMenu(
                key: 'lancar-notas',
                title: 'Lançar notas',
                href: action([LancarNotasController::class, 'index']),
                icon: 'ClipboardPenLine',
                can: fn () => $user->can('notas.create')
                    && $user->instituicao_id !== null
                    && ! $user->hasRole('Secretario do Curso')
                    && $user->hasAnyRole([
                        'Director',
                        'Subdirector',
                        'Secretaria',
                        'Professor',
                    ]),
            ),
            new ItemMenu(
                key: 'minhas-notas',
                title: 'Minhas Notas',
                shortTitle: 'Notas',
                href: action([NotaAlunoController::class, 'index']),
                icon: 'FileTextIcon',
                can: fn () => ! $user->isSuperAdmin()
                    && $user->hasRole('Aluno')
                    && $gate->allows('viewAny', Nota::class),
            ),
        ], 'avaliacao');
    }
}
