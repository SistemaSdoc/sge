<?php

namespace App\Services\Central\Menu;

use App\Http\Controllers\Central\AnoLectivoController;
use App\Http\Controllers\Central\CursoController;
use App\Http\Controllers\Central\DisciplinaController;
use App\Http\Controllers\Central\TenantController;
use App\Http\Controllers\Central\TipoDocumentoController;
use App\Http\Controllers\Central\UserController;
use App\Models\Tenant\User;
use Illuminate\Support\Facades\Auth;

final class SidebarMenuService
{
    private const string GROUP_CLIENTS_ID = 'gestao_clientes';

    private const string GROUP_USERS_ID = 'gestao_utilizadores';

    private const string GROUP_DEVELOPERS_ID = 'desenvolvedores';

    public function build(): array
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();

        $ministerio = new MenuItem(
            key: 'ministerio',
            title: 'Relatório Nacional',
            href: url('/ministerio'),
            icon: 'BarChart3',
            can: true,
        );

        // O utilizador do Ministério só vê o relatório
        if ($user?->hasRole('ministerio')) {
            return [(new MenuGroup('Ministério', [$ministerio], 'ministerio'))->toArray()];
        }

        $groups = [

            new MenuGroup('Gestão de Clientes', [
                new MenuItem(
                    key: 'dashboard',
                    title: 'Dashboard',
                    shortTitle: 'Início',
                    href: route('central.dashboard'),
                    icon: 'LayoutGrid',
                    can: true,
                ),

                new MenuItem(
                    key: 'estatisticas',
                    title: 'Painel geral',
                    href: url('/estatisticas'),
                    icon: 'BarChart3',
                    can: true,
                ),

                new MenuItem(
                    key: 'tenants',
                    title: 'Instituições',
                    shortTitle: 'Tenants',
                    href: action([TenantController::class, 'index']),
                    icon: 'Building2',
                    can: true,
                ),

                new MenuItem(
                    key: 'auditoria',
                    title: 'Auditoria',
                    shortTitle: 'Auditoria',
                    href: route('central.dashboard.auditoria.index'),
                    icon: 'ClipboardList',
                    can: fn (): bool => $user?->hasRole('SuperAdmin') ?? false,
                ),

                new MenuItem(
                    key: 'cursos',
                    title: 'Cursos',
                    shortTitle: 'Cursos',
                    href: action([CursoController::class, 'index']),
                    icon: 'BookOpen',
                    can: true,
                ),

                new MenuItem(
                    key: 'anos-lectivos',
                    title: 'Anos Lectivos',
                    shortTitle: 'Anos',
                    href: action([AnoLectivoController::class, 'index']),
                    icon: 'LibraryBig',
                    can: true,
                ),

                new MenuItem(
                    key: 'disciplinas',
                    title: 'Disciplinas',
                    href: action([DisciplinaController::class, 'index']),
                    icon: 'BookText',
                    can: true,
                ),

                new MenuItem(
                    key: 'tipos-documentos',
                    title: 'Tipos de Documentos',
                    href: action([TipoDocumentoController::class, 'index']),
                    icon: 'Files',
                    can: true,
                ),

                new MenuItem(
                    key: 'calendario-anual',
                    title: 'Calendários',
                    href: route('central.dashboard.calendario-anual'),
                    icon: 'CalendarDays',
                    can: true,
                ),
            ], self::GROUP_CLIENTS_ID),

            new MenuGroup('Gestão de Usuários', [
                new MenuItem(
                    key: 'users',
                    title: 'Usuários',
                    href: action([UserController::class, 'index']),
                    icon: 'Users',
                    can: true,
                ),
            ], self::GROUP_USERS_ID),

            new MenuGroup('Desenvolvedores', [
                new MenuItem(
                    key: 'desenvolvedor',
                    title: 'Diagnóstico do sistema',
                    href: route('central.dashboard.development.index'),
                    icon: 'Code2',
                    can: fn (): bool => $user?->hasAnyRole(['SuperAdmin', 'Developer']) ?? false,
                ),
            ], self::GROUP_DEVELOPERS_ID),

            new MenuGroup('Ministério', [$ministerio], 'ministerio'),
        ];

        return array_values(array_filter(
            array_map(fn (MenuGroup $group) => $group->toArray(), $groups),
        ));
    }
}
