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
 * Constrói os itens de pessoas e gestão de utilizadores.
 */
final class GrupoMenuPessoas
{
    /**
     * Cria o grupo Pessoas com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador e permissões activos.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Pessoas', [
            new ItemMenu(
                key: 'alunos',
                title: 'Alunos',
                href: action([AlunoController::class, 'index']),
                icon: 'Users',
                can: fn () => $gate->allows('viewAny', Aluno::class),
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
        ], 'pessoas');
    }
}
