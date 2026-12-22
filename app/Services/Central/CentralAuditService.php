<?php

namespace App\Services\Central;

use App\Enums\TenantStatus;
use App\Models\Central\Tenant;
use App\Models\Tenant\AuditEvent;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Exceptions\TenantDatabaseDoesNotExistException;

class CentralAuditService
{
    /**
     * @param  array{
     *     tenant?: string|null,
     *     search?: string|null,
     *     category?: string|null,
     *     action?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * }  $filters
     * @return array{
     *     events: array<int, array<string, mixed>>,
     *     total: int,
     *     tenants: array<int, array{id: string, label: string}>,
     *     unavailable_tenants: array<int, array{id: string, name: string, reason: string}>
     * }
     */
    public function getEvents(array $filters, int $page, int $perPage): array
    {
        $limit = $page * $perPage;
        $tenants = Tenant::query()
            ->orderBy('instituicao_nome')
            ->orderBy('id')
            ->get(['id', 'instituicao_nome', 'status']);

        $events = collect();
        $total = 0;
        $tenantOptions = [];
        $unavailableTenants = [];

        foreach ($tenants as $tenant) {
            $tenantId = (string) $tenant->getTenantKey();
            $tenantName = $tenant->instituicao_nome ?: $tenantId;
            $tenantOptions[] = [
                'id' => $tenantId,
                'label' => $tenantName,
            ];

            if (($filters['tenant'] ?? null) && $filters['tenant'] !== $tenantId) {
                continue;
            }

            if (! in_array($tenant->status, [
                TenantStatus::ACTIVE,
                TenantStatus::TRIAL,
                TenantStatus::SUSPENDED,
                TenantStatus::ARCHIVED,
            ], true)) {
                $unavailableTenants[] = [
                    'id' => $tenantId,
                    'name' => $tenantName,
                    'reason' => 'A base de dados ainda não está disponível.',
                ];

                continue;
            }

            try {
                $tenantEvents = $this->runInTenantContext($tenant, function () use ($filters, $limit): array {
                    if (! Schema::connection('tenant')->hasTable('audit_events')) {
                        return [
                            'table_exists' => false,
                            'total' => 0,
                            'events' => [],
                        ];
                    }

                    $query = AuditEvent::on('tenant');
                    $this->applyFilters($query, $filters);
                    $total = (clone $query)->count();

                    $eventRecords = $query
                        ->orderByDesc('occurred_at')
                        ->orderByDesc('id')
                        ->limit($limit)
                        ->get([
                            'id',
                            'actor_name',
                            'actor_email',
                            'action',
                            'subject_label',
                            'changes',
                            'ip_address',
                            'occurred_at',
                        ])
                        ->map(fn (AuditEvent $event): array => [
                            'id' => (string) $event->getKey(),
                            'actor_name' => $event->actor_name,
                            'actor_email' => $event->actor_email,
                            'action' => $event->action,
                            'action_label' => AuditEvent::ACTION_LABELS[$event->action] ?? $event->action,
                            'subject_label' => $event->subject_label,
                            'changes' => $event->changes ?? [],
                            'ip_address' => $event->ip_address,
                            'occurred_at' => $event->occurred_at?->toIso8601String(),
                            'sort_timestamp' => $event->occurred_at?->getTimestamp() ?? 0,
                        ])
                        ->all();

                    return [
                        'table_exists' => true,
                        'total' => $total,
                        'events' => $eventRecords,
                    ];
                });
            } catch (TenantDatabaseDoesNotExistException $exception) {
                Log::warning('Tenant database unavailable while reading central audit events.', [
                    'tenant_id' => $tenantId,
                    'exception' => $exception,
                ]);

                $unavailableTenants[] = [
                    'id' => $tenantId,
                    'name' => $tenantName,
                    'reason' => 'A base de dados não foi encontrada.',
                ];

                continue;
            } catch (QueryException $exception) {
                if (! $this->isMissingAuditStorage($exception)) {
                    throw $exception;
                }

                Log::warning('Tenant audit storage unavailable while reading central audit events.', [
                    'tenant_id' => $tenantId,
                    'exception' => $exception,
                ]);

                $unavailableTenants[] = [
                    'id' => $tenantId,
                    'name' => $tenantName,
                    'reason' => 'A tabela de auditoria ainda não foi criada.',
                ];

                continue;
            }

            if (! $tenantEvents['table_exists']) {
                Log::warning('Tenant has no audit_events table.', [
                    'tenant_id' => $tenantId,
                ]);

                $unavailableTenants[] = [
                    'id' => $tenantId,
                    'name' => $tenantName,
                    'reason' => 'A tabela de auditoria ainda não foi criada.',
                ];

                continue;
            }

            $total += $tenantEvents['total'];

            foreach ($tenantEvents['events'] as $event) {
                $event['tenant_id'] = $tenantId;
                $event['tenant_name'] = $tenantName;
                $events->push($event);
            }
        }

        $pageEvents = $events
            ->sort(function (array $left, array $right): int {
                $timestampOrder = $right['sort_timestamp'] <=> $left['sort_timestamp'];

                if ($timestampOrder !== 0) {
                    return $timestampOrder;
                }

                $tenantOrder = strcmp($left['tenant_id'], $right['tenant_id']);

                return $tenantOrder !== 0
                    ? $tenantOrder
                    : strcmp($right['id'], $left['id']);
            })
            ->slice(($page - 1) * $perPage, $perPage)
            ->map(function (array $event): array {
                unset($event['sort_timestamp']);

                return $event;
            })
            ->values()
            ->all();

        return [
            'events' => $pageEvents,
            'total' => $total,
            'tenants' => $tenantOptions,
            'unavailable_tenants' => $unavailableTenants,
        ];
    }

    /**
     * @param  Builder<AuditEvent>  $query
     * @param  array<string, string|null>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['search'] ?? null) {
            $search = $filters['search'];
            $query->where(function (Builder $query) use ($search): void {
                $query
                    ->where('actor_name', 'like', "%{$search}%")
                    ->orWhere('actor_email', 'like', "%{$search}%")
                    ->orWhere('subject_label', 'like', "%{$search}%");
            });
        }

        if ($filters['category'] ?? null) {
            $categoryActions = collect(AuditEvent::ACTION_LABELS)
                ->keys()
                ->filter(fn (string $action): bool => AuditEvent::categoryForAction($action) === $filters['category'])
                ->all();

            $query->whereIn('action', $categoryActions);
        }

        if ($filters['action'] ?? null) {
            $query->where('action', $filters['action']);
        }

        if ($filters['date_from'] ?? null) {
            $query->whereDate('occurred_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] ?? null) {
            $query->whereDate('occurred_at', '<=', $filters['date_to']);
        }
    }

    private function runInTenantContext(Tenant $tenant, Closure $callback): mixed
    {
        $previousTenant = tenancy()->tenant;

        try {
            tenancy()->initialize($tenant);

            return $callback();
        } finally {
            if ($previousTenant !== null) {
                tenancy()->initialize($previousTenant);
            } elseif (tenancy()->initialized) {
                tenancy()->end();
            }
        }
    }

    private function isMissingAuditStorage(QueryException $exception): bool
    {
        return $exception->getConnectionName() === 'tenant'
            && (
                in_array((string) $exception->getCode(), ['3D000', '42P01', '42S02'], true)
                || in_array((int) ($exception->errorInfo[1] ?? 0), [1049, 1146], true)
            );
    }
}
