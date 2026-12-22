<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\CursoTuteladoController;
use App\Http\Controllers\Tenant\GrelhaCurricularController;
use App\Http\Controllers\Tenant\InscricaoController;
use App\Http\Controllers\Tenant\PlanificacaoController;
use App\Http\Controllers\Tenant\TurmaController;
use App\Models\Tenant\Inscricao;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Planificacao;
use App\Models\Tenant\Turma;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens da navegação académica.
 */
final class GrupoMenuAcademico
{
    /**
     * Cria o grupo Académico com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador e permissões activos.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Académico', [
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
                key: 'turmas',
                title: 'Turmas',
                href: action([TurmaController::class, 'index']),
                icon: 'Users',
                can: fn () => $gate->allows('viewAny', Turma::class),
            ),
            new ItemMenu(
                key: 'inscricoes',
                title: 'Matrículas',
                shortTitle: 'Matrículas',
                href: action([InscricaoController::class, 'index']),
                icon: 'ClipboardList',
                can: fn () => $gate->allows('viewAny', Inscricao::class),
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
                key: 'grelha-curricular',
                title: 'Grelha Curricular',
                href: action([GrelhaCurricularController::class, 'index']),
                icon: 'LayoutList',
                can: fn () => ! $user->isSuperAdmin()
                    && $user->hasRole('Aluno')
                    && $gate->allows('grelha-curricular.viewAny'),
            ),
            new ItemMenu(
                key: 'planificacoes',
                title: 'Planificações',
                href: action([PlanificacaoController::class, 'index']),
                icon: 'NotebookPen',
                can: fn () => $gate->allows('viewAny', Planificacao::class),
            ),
            new ItemMenu(
                key: 'minhas-aulas',
                title: 'Aulas e Sumários',
                shortTitle: 'Aulas',
                href: route('tenant.dashboard.professor.aulas.index'),
                icon: 'BookMarked',
                can: fn () => $user->hasRole('Professor')
                    && $gate->allows('aula.viewAny'),
            ),
            new ItemMenu(
                key: 'sumarios-aluno',
                title: 'Aulas e Sumários',
                shortTitle: 'Sumários',
                href: route('tenant.dashboard.aulas.index'),
                icon: 'BookOpen',
                can: fn () => $user->hasRole('Aluno')
                    && $gate->allows('aula.viewAny'),
            ),
            new ItemMenu(
                key: 'aulas-direcao',
                title: 'Aulas e Sumários',
                shortTitle: 'Aulas',
                href: route('tenant.dashboard.aulas.index'),
                icon: 'BookOpenCheck',
                can: fn () => $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria', 'Coordenador'])
                    && $gate->allows('aula.viewAny'),
            ),
        ], 'academico');
    }
}
