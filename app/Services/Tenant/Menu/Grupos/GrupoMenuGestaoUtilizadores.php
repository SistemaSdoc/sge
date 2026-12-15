<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\AlunoController;
use App\Http\Controllers\Tenant\AuditoriaController;
use App\Http\Controllers\Tenant\ProfessorController;
use App\Http\Controllers\Tenant\RoleController;
use App\Http\Controllers\Tenant\UserController;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\Professor;
use App\Models\Tenant\User;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;
use Spatie\Permission\Models\Role;

/**
 * Constrói os itens de gestão de utilizadores, funções, professores e alunos.
 */
final class GrupoMenuGestaoUtilizadores
{
    /**
     * Cria o grupo Usuários com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador, Gate e navegação PAP activos.
     * @return GrupoMenu Grupo Usuários não serializado.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Usuários', [
            new ItemMenu(
                key: 'usuarios',
                title: 'Usuários',
                href: action([UserController::class, 'index']),
                icon: 'UserCog',
                can: fn () => $gate->allows('viewAny', User::class),
            ),
            new ItemMenu(
                key: 'roles',
                title: 'Funções e permissões',
                href: action([RoleController::class, 'index']),
                icon: 'ShieldCheck',
                can: fn () => $gate->allows('viewAny', Role::class),
            ),
            new ItemMenu(
                key: 'auditoria',
                title: 'Auditoria',
                href: action([AuditoriaController::class, 'index']),
                icon: 'ClipboardList',
                can: fn () => $user->hasRole('Director'),
            ),
            new ItemMenu(
                key: 'professores',
                title: 'Professores',
                href: action([ProfessorController::class, 'index']),
                icon: 'UserSquareIcon',
                can: fn () => $gate->allows('viewAny', Professor::class)
                    || $user->hasRole('Secretario do Curso'),
                disabled: ! $gate->allows('viewAny', Professor::class),
            ),
            new ItemMenu(
                key: 'alunos',
                title: 'Alunos',
                href: action([AlunoController::class, 'index']),
                icon: 'Users',
                can: fn () => $gate->allows('viewAny', Aluno::class),
            ),
        ]);
    }
}
