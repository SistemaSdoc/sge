<?php

namespace App\Services\Central\Menu;

use Closure;

final class MenuItem
{
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $href,
        public readonly string $icon,
        public readonly Closure|bool $can = true,
        public readonly ?int $mobilePriority = null,
        public readonly ?string $shortTitle = null,
    ) {}

    public function isVisible(): bool
    {
        return $this->can instanceof Closure
            ? (bool) \call_user_func($this->can)
            : $this->can;
    }

    public function toArray(): array
    {
        $item = [
            'key' => $this->key,
            'title' => $this->title,
            'href' => $this->href,
            'icon' => $this->icon,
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
