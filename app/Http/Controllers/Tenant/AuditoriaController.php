<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\AuditEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditoriaController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(array_keys(AuditEvent::ACTION_CATEGORIES))],
            'action' => ['nullable', Rule::in(array_keys(AuditEvent::ACTION_LABELS))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $events = AuditEvent::query()
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query
                            ->where('actor_name', 'like', "%{$search}%")
                            ->orWhere('actor_email', 'like', "%{$search}%")
                            ->orWhere('subject_label', 'like', "%{$search}%");
                    });
                },
            )
            ->when(
                $filters['category'] ?? null,
                function (Builder $query, string $category): Builder {
                    $categoryActions = collect(AuditEvent::ACTION_LABELS)
                        ->keys()
                        ->filter(
                            fn (string $action): bool => AuditEvent::categoryForAction($action) === $category,
                        )
                        ->all();

                    return $query->whereIn('action', $categoryActions);
                },
            )
            ->when(
                $filters['action'] ?? null,
                fn (Builder $query, string $action): Builder => $query->where('action', $action),
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $date): Builder => $query->whereDate('occurred_at', '>=', $date),
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $date): Builder => $query->whereDate('occurred_at', '<=', $date),
            )
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AuditEvent $event): array => [
                'id' => $event->id,
                'actor_name' => $event->actor_name,
                'actor_email' => $event->actor_email,
                'action' => $event->action,
                'action_label' => AuditEvent::ACTION_LABELS[$event->action] ?? $event->action,
                'subject_label' => $event->subject_label,
                'changes' => $event->changes ?? [],
                'ip_address' => $event->ip_address,
                'occurred_at' => $event->occurred_at->toIso8601String(),
            ]);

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

        return Inertia::render('tenant/diretor/auditoria/index', [
            'events' => $events,
            'actions' => $actions->all(),
            'categories' => $categories,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'category' => $filters['category'] ?? '',
                'action' => $filters['action'] ?? '',
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
            ],
        ]);
    }
}
