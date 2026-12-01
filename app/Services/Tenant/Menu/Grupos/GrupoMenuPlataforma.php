<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\AnoLectivoController;
use App\Http\Controllers\Tenant\CalendarioAnualController;
use App\Http\Controllers\Tenant\ClasseController;
use App\Http\Controllers\Tenant\CursoTuteladoController;
use App\Http\Controllers\Tenant\DocumentosController;
use App\Http\Controllers\Tenant\GrelhaCurricularController;
use App\Http\Controllers\Tenant\InstituicaoController;
use App\Http\Controllers\Tenant\NotaAlunoController;
use App\Http\Controllers\Tenant\PautaController;
use App\Http\Controllers\Tenant\RegraAvaliacaoController;
use App\Http\Controllers\Tenant\SolicitacaoEdicaoPautaController;
use App\Http\Controllers\Tenant\TurmaController;
use App\Http\Controllers\Tenant\TurnoController;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Classe;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Nota;
use App\Models\Tenant\RegraAvaliacao;
use App\Models\Tenant\SolicitacaoEdicaoPauta;
use App\Models\Tenant\Turma;
use App\Models\Tenant\Turno;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens da área principal da plataforma tenant.
 */
final class GrupoMenuPlataforma
{
    /**
     * Cria o grupo Plataforma com os destinos e regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Plataforma não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;
        $grupoPapNavigation = $contexto->grupoPapNavigation;

        return new GrupoMenu('Plataforma', [
            new ItemMenu(
                key: 'dashboard',
                title: 'Dashboard',
                shortTitle: 'Início',
                href: route('tenant.dashboard'),
                icon: 'LayoutGrid',
                can: true,
            ),

            /*
            new ItemMenu(
                key: 'instituicoes',
                title: 'Instituições',
                href: action([InstituicaoController::class, 'index']),
                icon: 'Building2',
                can: fn () => $gate->allows('viewAny', Instituicao::class),
            ),
            */

            new ItemMenu(
                key: 'minha-instituicao',
                title: 'Minha Instituição',
                shortTitle: 'Instituição',
                href: (function () use ($user) {
                    $id = $user->instituicao_id;

                    return $id
                        ? action([InstituicaoController::class, 'show'], ['instituicao' => $id])
                        : '#';
                })(),
                icon: 'Building2',
                can: function () use ($user, $gate) {
                    if (! $user->instituicao_id) {
                        return false;
                    }

                    $instituicao = Instituicao::find($user->instituicao_id, ['id']);

                    return ! $user->hasRole('Secretario do Curso')
                        && $instituicao
                        && $gate->allows('view', $instituicao);
                },
            ),

            new ItemMenu(
                key: 'meus-cursos',
                title: 'Meus Cursos',
                shortTitle: 'Cursos',
                href: (function () use ($user) {
                    $id = $user->instituicao_id;

                    return $id
                        ? action([CursoTuteladoController::class, 'index'], ['instituicao' => $id])
                        : '#';
                })(),
                icon: 'BookIcon',
                can: function () use ($user, $gate) {
                    if (! $user->instituicao_id) {
                        return false;
                    }

                    $instituicao = Instituicao::find($user->instituicao_id, ['id']);

                    return $instituicao
                        && ($gate->allows('view', $instituicao)
                            || ($user->hasRole('Secretario do Curso')
                                && $user->cursosSecretariados()->exists()));
                },
            ),

            new ItemMenu(
                key: 'classes',
                title: 'Classes',
                href: action([ClasseController::class, 'index']),
                icon: 'GraduationCap',
                can: $gate->allows('viewAny', Classe::class),
            ),

            new ItemMenu(
                key: 'turnos',
                title: 'Turnos',
                href: action([TurnoController::class, 'index']),
                icon: 'Clock4',
                can: $gate->allows('viewAny', Turno::class),
            ),

            new ItemMenu(
                key: 'turmas',
                title: 'Turmas',
                href: action([TurmaController::class, 'index']),
                icon: 'Users',
                can: fn () => $gate->allows('viewAny', Turma::class),
            ),

            new ItemMenu(
                key: 'pautas',
                title: 'Pautas',
                href: action([PautaController::class, 'index']),
                icon: 'FileText',
                can: fn () => $gate->allows('pauta.viewAny'),
            ),

            new ItemMenu(
                key: 'grelha-curricular',
                title: 'Grelha Curricular',
                href: action([GrelhaCurricularController::class, 'index']),
                icon: 'LayoutList',
                can: fn () => ! $user->isSuperAdmin()
                    && $user->hasRole('Aluno')
                    && $gate->allows('grelha-curricular.viewAny'),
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

            new ItemMenu(
                key: 'horarios',
                title: 'Horários',
                href: route('tenant.dashboard.horarios'),
                icon: 'CalendarClock',
                can: fn () => ! $user->isSuperAdmin()
                    && $user->hasAnyRole(['Aluno', 'Professor', 'Director'])
                    && $gate->allows('horarios.viewAny'),
            ),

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
                key: 'regras-avaliacao',
                title: 'Regras de Avaliação',
                href: action([RegraAvaliacaoController::class, 'index']),
                icon: 'Scale',
                can: fn () => $gate->allows('viewAny', RegraAvaliacao::class),
            ),

            new ItemMenu(
                key: 'anos-lectivos',
                title: 'Anos Lectivos',
                href: action([AnoLectivoController::class, 'index']),
                icon: 'Calendar1',
                can: fn () => $gate->allows('viewAny', AnoLectivo::class),
            ),

            new ItemMenu(
                key: 'calendario-anual',
                title: 'Calendários',
                href: action([CalendarioAnualController::class, 'index']),
                icon: 'CalendarDays',
                can: true,
            ),

            new ItemMenu(
                key: 'solicitacao-lancamento-notas',
                title: 'Solicitações de Lançamentos',
                href: action([SolicitacaoEdicaoPautaController::class, 'index']),
                icon: 'ClipboardPen',
                can: fn () => $gate->allows('viewAny', SolicitacaoEdicaoPauta::class),
            ),

            new ItemMenu(
                key: 'documentos-escolares',
                title: 'Documentos Escolares',
                href: action([DocumentosController::class, 'index']),
                icon: 'FileText',
                can: fn () => $gate->allows('documentos.viewAny'),
            ),
        ]);
    }
}
