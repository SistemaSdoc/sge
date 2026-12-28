<?php

namespace App\Services\Tenant\Menu;

use App\Services\Tenant\Menu\Grupos\GrupoMenuAcademico;
use App\Services\Tenant\Menu\Grupos\GrupoMenuAvaliacao;
use App\Services\Tenant\Menu\Grupos\GrupoMenuComunicacao;
use App\Services\Tenant\Menu\Grupos\GrupoMenuDocumentosFinancas;
use App\Services\Tenant\Menu\Grupos\GrupoMenuInicio;
use App\Services\Tenant\Menu\Grupos\GrupoMenuInstituicao;
use App\Services\Tenant\Menu\Grupos\GrupoMenuPap;
use App\Services\Tenant\Menu\Grupos\GrupoMenuPessoas;

/**
 * Reúne os grupos finais do menu tenant na ordem de apresentação.
 */
final class CatalogoMenuInstituicao
{
    /**
     * Recebe os construtores dos grupos finais do menu tenant.
     */
    public function __construct(
        private readonly GrupoMenuInicio $grupoMenuInicio,
        private readonly GrupoMenuAcademico $grupoMenuAcademico,
        private readonly GrupoMenuAvaliacao $grupoMenuAvaliacao,
        private readonly GrupoMenuPessoas $grupoMenuPessoas,
        private readonly GrupoMenuInstituicao $grupoMenuInstituicao,
        private readonly GrupoMenuDocumentosFinancas $grupoMenuDocumentosFinancas,
        private readonly GrupoMenuComunicacao $grupoMenuComunicacao,
        private readonly GrupoMenuPap $grupoMenuPap,
    ) {}

    /**
     * Constrói os grupos finais de navegação do tenant.
     *
     * @param  ContextoMenuInstituicao  $contexto  Dados partilhados para construir os grupos.
     * @return list<GrupoMenu>
     */
    public function build(ContextoMenuInstituicao $contexto): array
    {
        return [
            $this->grupoMenuInicio->build($contexto),
            $this->grupoMenuAcademico->build($contexto),
            $this->grupoMenuAvaliacao->build($contexto),
            $this->grupoMenuPap->build($contexto),
            $this->grupoMenuPessoas->build($contexto),
            $this->grupoMenuInstituicao->build($contexto),
            $this->grupoMenuDocumentosFinancas->build($contexto),
            $this->grupoMenuComunicacao->build($contexto),
        ];
    }
}
