<?php

namespace App\Services\Tenant\Menu\Grupos;

use App\Http\Controllers\Tenant\AnoLectivoController;
use App\Http\Controllers\Tenant\CalendarioAnualController;
use App\Http\Controllers\Tenant\ClasseController;
use App\Http\Controllers\Tenant\Colegios\ColegioController;
use App\Http\Controllers\Tenant\InstituicaoController;
use App\Http\Controllers\Tenant\TurnoController;
use App\Models\Central\AnoLectivo;
use App\Models\Tenant\Classe;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turno;
use App\Services\Tenant\Menu\ContextoMenuInstituicao;
use App\Services\Tenant\Menu\GrupoMenu;
use App\Services\Tenant\Menu\ItemMenu;

/**
 * Constrói os itens de gestão da instituição.
 */
final class GrupoMenuInstituicao
{
    /**
     * Cria o grupo Instituição com as regras de acesso actuais.
     *
     * @param  ContextoMenuInstituicao  $contexto  Utilizador e permissões activos.
     */
    public function build(ContextoMenuInstituicao $contexto): GrupoMenu
    {
        $user = $contexto->user;
        $gate = $contexto->gate;

        return new GrupoMenu('Instituição', [
            new ItemMenu(
                key: 'minha-instituicao',
                title: 'Minha Instituição',
                shortTitle: 'Instituição',
                href: (function () use ($user) {
                    $id = $user->instituicao_id;

                    return $id ? action([InstituicaoController::class, 'show'], ['instituicao' => $id]) : '#';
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
                key: 'colegios',
                title: 'Colégios Tutelados',
                href: (function () use ($user) {
                    $id = $user->instituicao_id;

                    return $id
                        ? action([ColegioController::class, 'index'], ['instituicao' => $id])
                        : '#';
                })(),
                icon: 'Landmark',
                can: fn () => $gate->allows('colegios.viewAny')
                    && $user->instituicao?->tipo === 'instituto',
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
                key: 'calendario-anual',
                title: 'Calendários',
                href: action([CalendarioAnualController::class, 'index']),
                icon: 'CalendarDays',
                can: true,
            ),

            new ItemMenu(
                key: 'anos-lectivos',
                title: 'Anos Lectivos',
                href: action([AnoLectivoController::class, 'index']),
                icon: 'Calendar1',
                can: fn () => $gate->allows('viewAny', AnoLectivo::class),
            ),

            new ItemMenu(
                key: 'auditoria',
                title: 'Auditoria',
                href: route('tenant.dashboard.auditoria.index'),
                icon: 'ClipboardList',
                can: fn () => $user->hasRole('Director'),
            ),

         
        ], 'instituicao');
    }
}
