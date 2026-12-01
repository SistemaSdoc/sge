<?php

namespace App\Services\Tenant\Menu;

use App\Models\Tenant\User;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;

/**
 * Reúne os dados necessários para construir os grupos do menu tenant.
 */
final class ContextoMenuInstituicao
{
    /**
     * Cria o contexto partilhado pelos construtores de grupos.
     *
     * @param  User  $user  Utilizador autenticado no tenant.
     * @param  GateContract  $gate  Instância do Gate associada ao utilizador.
     * @param  array{title: string, href: string, visible: bool}  $grupoPapNavigation
     */
    public function __construct(
        public readonly User $user,
        public readonly GateContract $gate,
        public readonly array $grupoPapNavigation,
    ) {}
}
