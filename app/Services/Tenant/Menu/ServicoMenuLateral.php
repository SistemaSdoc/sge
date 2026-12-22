<?php

namespace App\Services\Tenant\Menu;

use App\Models\Tenant\User;
use App\Services\Tenant\GrupoPap\GrupoPapNavigationService;
use App\Services\Tenant\Menu\Filtros\AtribuidorPrioridadesMenuMovel;
use App\Services\Tenant\Menu\Filtros\FiltroSecretarioCurso;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Orquestra a criação, filtragem e serialização do menu lateral tenant.
 */
final class ServicoMenuLateral
{
    /**
     * Recebe os serviços necessários para montar o menu tenant.
     *
     * @param  GrupoPapNavigationService  $grupoPapNavigationService  Resolve destinos PAP por utilizador.
     * @param  CatalogoMenuInstituicao  $catalogoMenuInstituicao  Constrói os grupos finais do menu.
     * @param  FiltroSecretarioCurso  $filtroSecretarioCurso  Restringe o menu do Secretário do Curso.
     * @param  AtribuidorPrioridadesMenuMovel  $atribuidorPrioridadesMenuMovel  Acrescenta prioridades móveis por perfil.
     */
    public function __construct(
        private readonly GrupoPapNavigationService $grupoPapNavigationService,
        private readonly CatalogoMenuInstituicao $catalogoMenuInstituicao,
        private readonly FiltroSecretarioCurso $filtroSecretarioCurso,
        private readonly AtribuidorPrioridadesMenuMovel $atribuidorPrioridadesMenuMovel,
    ) {}

    /**
     * Constrói o menu visível do utilizador autenticado no tenant.
     *
     * Os grupos e a ordem dos itens são definidos directamente pelos construtores
     * do catálogo. Depois da serialização, aplicam-se os filtros por perfil e os
     * metadados de prioridade mobile.
     *
     * @return list<array{id: string, label: string, items: list<array<string, mixed>>}>
     */
    public function build(): array
    {
        $user = Auth::guard('tenant')->user();

        if (! $user instanceof User) {
            return [];
        }

        $contexto = new ContextoMenuInstituicao(
            user: $user,
            gate: Gate::forUser($user),
            grupoPapNavigation: $this->grupoPapNavigationService->resolve($user),
        );

        $menuGroups = array_values(array_filter(
            array_map(
                static fn (GrupoMenu $grupoMenu): ?array => $grupoMenu->toArray(),
                $this->catalogoMenuInstituicao->build($contexto),
            ),
        ));
        $menuGroups = $this->filtroSecretarioCurso->apply($menuGroups, $user);

        return $this->atribuidorPrioridadesMenuMovel->apply($menuGroups, $user);
    }
}
