<?php

namespace App\Services\Tenant\Menu;

/**
 * Agrupa itens da navegação sob um título comum.
 */
final class GrupoMenu
{
    /**
     * Cria um grupo de navegação.
     *
     * @param  string  $label  Título apresentado sobre os itens do grupo.
     * @param  list<ItemMenu>  $items  Itens pertencentes ao grupo.
     */
    public function __construct(
        public readonly string $label,
        public readonly array $items,
    ) {}

    /**
     * Serializa apenas os itens visíveis e omite grupos vazios.
     *
     * @return array{label: string, items: list<array<string, mixed>>}|null
     */
    public function toArray(): ?array
    {
        $visible = array_values(array_filter(
            $this->items,
            fn (ItemMenu $item): bool => $item->isVisible(),
        ));

        if ($visible === []) {
            return null;
        }

        return [
            'label' => $this->label,
            'items' => array_map(fn (ItemMenu $item) => $item->toArray(), $visible),
        ];
    }
}
