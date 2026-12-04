<?php

namespace App\Services\Tenant;

use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\User;

class DocumentosNavigationService
{
    public function sidebarUrl(User $user): string
    {
        if ($user->hasRole('Aluno')) {
            return route('tenant.dashboard.solicitacoes-documentos.index');
        }

        if ($user->instituicao_id !== null && $user->hasPermissionTo('documentos.viewAny')) {
            return route('tenant.dashboard.documentos.index');
        }

        return match ($user->instituicao?->tipo) {
            'instituto' => route('tenant.dashboard.solicitacoes-documentos.emissao.index'),
            'colegio' => route('tenant.dashboard.solicitacoes-documentos.colegio.index'),
            default => route('tenant.dashboard.documentos.index'),
        };
    }

    public function links(User $user, string $active): array
    {
        // "Pedidos de documentos": pedidos que o próprio colégio trata (aprovar, pagar, levantar).
        $links = match ($user->instituicao?->tipo) {
            'colegio' => [
                ['key' => 'colegio', 'label' => 'Pedidos de documentos', 'href' => route('tenant.dashboard.solicitacoes-documentos.colegio.index')],
            ],
            'instituto' => [
                ['key' => 'tutela', 'label' => 'Pedidos da tutela', 'href' => route('tenant.dashboard.solicitacoes-documentos.tutela.index')],
            ],
            default => [],
        };

        // "Pedidos para emitir": a única página onde se emite a partir de um pedido.
        // Substitui "Solicitações da tutela" e "Emissão de pedidos".
        if (
            $user->instituicao?->tipo === 'instituto'
            || (
                $user->instituicao?->tipo === 'colegio'
                && $user->hasPermissionTo('documentos.viewAny')
                && $this->temTutelaPropria($user)
            )
        ) {
            $links[] = [
                'key' => 'emissao',
                'label' => 'Pedidos para emitir',
                'href' => route('tenant.dashboard.solicitacoes-documentos.emissao.index'),
            ];
        }

        // "Emissão directa": emitir sem que ninguém tenha pedido.
        if ($user->instituicao_id !== null && $user->hasPermissionTo('documentos.viewAny')) {
            $links[] = [
                'key' => 'direct',
                'label' => 'Emissão directa',
                'href' => route('tenant.dashboard.documentos.index'),
            ];
        }

        return array_map(
            fn (array $link): array => [...$link, 'active' => $link['key'] === $active],
            $links,
        );
    }

    private function temTutelaPropria(User $user): bool
    {
        return $user->instituicao?->tipo === 'colegio'
            && CursoTutelado::query()
                ->where('tipo_tutela', 'propria')
                ->whereHas(
                    'instituicaoCurso',
                    fn ($query) => $query->where('instituicao_id', $user->instituicao_id),
                )
                ->exists();
    }
}
