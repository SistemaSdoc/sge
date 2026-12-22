<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Tenant;
use App\Models\Tenant\AuditEvent;
use App\Services\Central\CentralAuditService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditoriaController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request, CentralAuditService $auditService): Response
    {
        $filters = $request->validate([
            'tenant' => ['nullable', 'string', Rule::exists((new Tenant)->getTable(), 'id')],
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(array_keys(AuditEvent::ACTION_CATEGORIES))],
            'action' => ['nullable', Rule::in(array_keys(AuditEvent::ACTION_LABELS))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $page = (int) ($filters['page'] ?? 1);
        $result = $auditService->getEvents($filters, $page, self::PER_PAGE);
        $queryFilters = $filters;
        unset($queryFilters['page']);
        $events = new LengthAwarePaginator(
            $result['events'],
            $result['total'],
            self::PER_PAGE,
            $page,
            [
                'path' => $request->url(),
                'query' => array_filter($queryFilters, fn (?string $value): bool => $value !== null && $value !== ''),
            ],
        );

        $actions = collect(AuditEvent::ACTION_LABELS)
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
                'category' => AuditEvent::categoryForAction($value),
            ])
            ->values();

        $categories = $actions
            ->pluck('category')
            ->unique()
            ->map(fn (string $value): array => [
                'value' => $value,
                'label' => AuditEvent::ACTION_CATEGORIES[$value],
            ])
            ->values()
            ->all();

        return Inertia::render('central/auditoria/index', [
            'events' => $events,
            'tenants' => $result['tenants'],
            'unavailableTenants' => $result['unavailable_tenants'],
            'actions' => $actions->all(),
            'categories' => $categories,
            'filters' => [
                'tenant' => $filters['tenant'] ?? '',
                'search' => $filters['search'] ?? '',
                'category' => $filters['category'] ?? '',
                'action' => $filters['action'] ?? '',
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
            ],
        ]);
    }
}
