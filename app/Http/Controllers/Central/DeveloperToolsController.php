<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\DeveloperErrorEvent;
use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DeveloperToolsController extends Controller
{
    private const PER_PAGE = 20;

    private const ERROR_PAGES = [
        '403' => [
            'title' => 'Acesso negado',
            'description' => 'Resposta apresentada quando um utilizador não tem permissão.',
            'component' => 'errors/error-page',
            'props' => ['status' => 403],
        ],
        '404' => [
            'title' => 'Página não encontrada',
            'description' => 'Resposta apresentada quando o recurso solicitado não existe.',
            'component' => 'errors/error-page',
            'props' => ['status' => 404],
        ],
        '410' => [
            'title' => 'Recurso encerrado',
            'description' => 'Página personalizada para recursos permanentemente removidos.',
            'component' => 'errors/410',
            'props' => [],
        ],
        '500' => [
            'title' => 'Erro interno',
            'description' => 'Resposta apresentada quando ocorre um erro inesperado.',
            'component' => 'errors/error-page',
            'props' => ['status' => 500],
        ],
        '503' => [
            'title' => 'Serviço indisponível',
            'description' => 'Resposta apresentada durante uma indisponibilidade temporária.',
            'component' => 'errors/error-page',
            'props' => ['status' => 503],
        ],
        'tenant-pending-setup' => [
            'title' => 'Tenant pendente',
            'description' => 'Estado mostrado enquanto o espaço aguarda configuração.',
            'component' => 'errors/tenant-pending-setup',
            'props' => [],
        ],
        'tenant-configuring' => [
            'title' => 'Tenant em configuração',
            'description' => 'Estado mostrado durante a preparação da base de dados.',
            'component' => 'errors/tenant-configuring',
            'props' => [],
        ],
        'tenant-failed' => [
            'title' => 'Falha na configuração do tenant',
            'description' => 'Estado mostrado quando a configuração do espaço falha.',
            'component' => 'errors/tenant-failed',
            'props' => [],
        ],
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tenant' => ['nullable', 'string', Rule::exists((new Tenant)->getTable(), 'id')],
            'search' => ['nullable', 'string', 'max:120'],
            'status_code' => ['nullable', 'integer', 'between:500,599'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $retentionDays = (int) config('developer_errors.retention_days');

        $eventsQuery = DeveloperErrorEvent::query()
            ->where('occurred_at', '>=', now()->subDays($retentionDays))
            ->when($filters['tenant'] ?? null, fn (Builder $query, string $tenantId): Builder => $query->where('tenant_id', $tenantId))
            ->when($filters['status_code'] ?? null, fn (Builder $query, string $statusCode): Builder => $query->where('status_code', $statusCode))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('exception_class', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%")
                        ->orWhere('tenant_name', 'like', "%{$search}%")
                        ->orWhere('tenant_id', 'like', "%{$search}%")
                        ->orWhere('route_name', 'like', "%{$search}%");
                });
            })
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('occurred_at', '<=', $date))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        $errorEvents = $eventsQuery
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('central/development/index', [
            'errorEvents' => $errorEvents,
            'statusCodes' => DeveloperErrorEvent::query()
                ->where('occurred_at', '>=', now()->subDays($retentionDays))
                ->distinct()
                ->orderBy('status_code')
                ->pluck('status_code')
                ->all(),
            'tenants' => Tenant::query()
                ->orderBy('instituicao_nome')
                ->get(['id', 'instituicao_nome'])
                ->map(fn (Tenant $tenant): array => [
                    'id' => (string) $tenant->getTenantKey(),
                    'label' => $tenant->instituicao_nome ?: (string) $tenant->getTenantKey(),
                ])
                ->values(),
            'logViewerUrl' => route('log-viewer.index'),
            'retentionDays' => $retentionDays,
            'filters' => [
                'tenant' => $filters['tenant'] ?? '',
                'search' => $filters['search'] ?? '',
                'status_code' => isset($filters['status_code']) ? (string) $filters['status_code'] : '',
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
            ],
        ]);
    }

    public function preview(string $page): Response
    {
        $errorPage = self::ERROR_PAGES[$page] ?? abort(404);

        return Inertia::render($errorPage['component'], [
            ...$errorPage['props'],
            'preview' => true,
        ]);
    }
}
