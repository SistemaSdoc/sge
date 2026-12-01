<?php

namespace App\Services\Tenant\Menu;

use App\Services\Tenant\Menu\Grupos\GrupoMenuAvaliacao;
use App\Services\Tenant\Menu\Grupos\GrupoMenuComunicacao;
use App\Services\Tenant\Menu\Grupos\GrupoMenuDiarioAulas;
use App\Services\Tenant\Menu\Grupos\GrupoMenuGestaoColegios;
use App\Services\Tenant\Menu\Grupos\GrupoMenuGestaoUtilizadores;
use App\Services\Tenant\Menu\Grupos\GrupoMenuMatriculas;
use App\Services\Tenant\Menu\Grupos\GrupoMenuPagamentos;
use App\Services\Tenant\Menu\Grupos\GrupoMenuPlataforma;
use App\Services\Tenant\Menu\Grupos\GrupoMenuRelatorios;

/**
 * Reúne os grupos que compõem o menu lateral tenant, pela ordem de apresentação.
 */
final class CatalogoMenuInstituicao
{
    /**
     * Recebe os construtores dos grupos do catálogo tenant.
     *
     * @param  GrupoMenuPlataforma  $grupoMenuPlataforma  Grupo principal da plataforma.
     * @param  GrupoMenuAvaliacao  $grupoMenuAvaliacao  Grupo de avaliação.
     * @param  GrupoMenuDiarioAulas  $grupoMenuDiarioAulas  Grupo de diário de aulas.
     * @param  GrupoMenuMatriculas  $grupoMenuMatriculas  Grupo de matrículas.
     * @param  GrupoMenuGestaoUtilizadores  $grupoMenuGestaoUtilizadores  Grupo de utilizadores.
     * @param  GrupoMenuGestaoColegios  $grupoMenuGestaoColegios  Grupo de colégios.
     * @param  GrupoMenuPagamentos  $grupoMenuPagamentos  Grupo de pagamentos.
     * @param  GrupoMenuComunicacao  $grupoMenuComunicacao  Grupo de comunicação.
     * @param  GrupoMenuRelatorios  $grupoMenuRelatorios  Grupo de relatórios.
     */
    public function __construct(
        private readonly GrupoMenuPlataforma $grupoMenuPlataforma,
        private readonly GrupoMenuAvaliacao $grupoMenuAvaliacao,
        private readonly GrupoMenuDiarioAulas $grupoMenuDiarioAulas,
        private readonly GrupoMenuMatriculas $grupoMenuMatriculas,
        private readonly GrupoMenuGestaoUtilizadores $grupoMenuGestaoUtilizadores,
        private readonly GrupoMenuGestaoColegios $grupoMenuGestaoColegios,
        private readonly GrupoMenuPagamentos $grupoMenuPagamentos,
        private readonly GrupoMenuComunicacao $grupoMenuComunicacao,
        private readonly GrupoMenuRelatorios $grupoMenuRelatorios,
    ) {}

    /**
     * Constrói todos os grupos tenant pela ordem actualmente utilizada.
     *
     * @param  ContextoMenuInstituicao  $contexto  Dados partilhados para construir os grupos.
     * @return list<GrupoMenu>
     */
    public function build(ContextoMenuInstituicao $contexto): array
    {
        return [
            $this->grupoMenuPlataforma->build($contexto),
            $this->grupoMenuAvaliacao->build($contexto),
            $this->grupoMenuDiarioAulas->build($contexto),
            $this->grupoMenuMatriculas->build($contexto),
            $this->grupoMenuGestaoUtilizadores->build($contexto),
            $this->grupoMenuGestaoColegios->build($contexto),
            $this->grupoMenuPagamentos->build($contexto),
            $this->grupoMenuComunicacao->build($contexto),
            $this->grupoMenuRelatorios->build($contexto),
        ];
    }
}
