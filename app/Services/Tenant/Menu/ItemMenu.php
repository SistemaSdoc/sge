<?php

namespace App\Services\Tenant\Menu;

use Closure;

/**
 * Representa um destino da navegação tenant e as suas regras de apresentação.
 */
final class ItemMenu
{
    /**
     * Cria um item com os dados de rota, autorização e navegação móvel.
     *
     * @param  string  $key  Identificador único do item.
     * @param  string  $title  Título apresentado no menu.
     * @param  string  $href  URL do destino.
     * @param  string  $icon  Nome do ícone registado no frontend.
     * @param  Closure|bool  $can  Regra que determina se o item fica visível.
     * @param  bool  $disabled  Indica se o item deve ser apresentado desactivado.
     * @param  int|null  $mobilePriority  Ordem preferencial na navegação móvel.
     * @param  string|null  $shortTitle  Título compacto para ecrãs móveis.
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $href,
        public readonly string $icon,
        public readonly Closure|bool $can = true,
        public readonly bool $disabled = false,
        public readonly ?int $mobilePriority = null,
        public readonly ?string $shortTitle = null,
    ) {}

    /**
     * Avalia a regra de visibilidade do item.
     *
     * @return bool Indica se o utilizador pode ver o item.
     */
    public function isVisible(): bool
    {
        return $this->can instanceof Closure
            ? (bool) call_user_func($this->can)
            : $this->can;
    }

    /**
     * Serializa o item para os shared props do Inertia.
     *
     * @return array{key: string, title: string, href: string, icon: string, disabled: bool, mobile_priority?: int, short_title?: string}
     */
    public function toArray(): array
    {
        $item = [
            'key' => $this->key,
            'title' => $this->title,
            'href' => $this->href,
            'icon' => $this->icon,
            'disabled' => $this->disabled,
        ];

        if ($this->mobilePriority !== null) {
            $item['mobile_priority'] = $this->mobilePriority;
        }

        if ($this->shortTitle !== null) {
            $item['short_title'] = $this->shortTitle;
        }

        return $item;
    }
}
