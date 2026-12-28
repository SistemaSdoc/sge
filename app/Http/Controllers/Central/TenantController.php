<?php

namespace App\Http\Controllers\Central;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Central\Tenant\StoreTenantRequest;
use App\Http\Requests\Central\Tenant\UpdateTenantRequest;
use App\Http\Resources\Central\Tenant\TenantIndexResource;
use App\Models\Central\Tenant;
use App\Services\Central\TenantMetricsService;
use App\Services\Central\TenantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class TenantController extends Controller
{
    public function __construct(
        private TenantService $tenantService
    ) {}

    /**
     * Lista todos os tenants paginados com instituições.
     */
    public function index(Request $request)
    {
        $tenantsPagineted = TenantIndexResource::collection(
            $this->tenantService->getTenantsWithInstituicoes(
                $request->string('search')->toString(),
                $request->string('tipo')->toString(),
            )
        );

        return Inertia::render('central/tenants/index', [
            'tenants' => $tenantsPagineted,
            'filters' => $request->only('search', 'tipo'),
        ]);
    } 

    /**
     * Exibe formulário de criação de tenant.
     */
    public function create()
    {
        return Inertia::render('central/tenants/create', $this->listasLocalizacao());
    }

    /**
     * Cria um novo tenant com dados da instituição.
     */
    public function store(StoreTenantRequest $request)
    {
        $validated = $request->validated();

        $this->tenantService->createTenant($validated);

        return redirect()->route('central.dashboard.tenants.index');
    }

    /**
     * Exibe detalhes de um tenant específico.
     */
    public function show(Tenant $tenant)
    {
        $tenant->load('domains');

        if ($tenant->status === TenantStatus::FAILED) {
            return Inertia::render('central/tenants/provisioning-failed', [
                'tenant' => [
                    'id' => $tenant->id,
                    'domain' => $tenant->domains?->first()?->domain,
                    'status' => $tenant->status->value,
                    'target_status' => $tenant->provisioning_target_status,
                    'attempts' => $tenant->provisioning_attempts,
                    'error' => $tenant->provisioning_error,
                ],
            ]);
        }

        if ($tenant->status === TenantStatus::PENDING) {
            return Inertia::render('central/tenants/pending', [
                'tenant' => [
                    'id' => $tenant->id,
                    'domain' => $tenant->domains?->first()?->domain,
                    'status' => $tenant->status->value,
                    'availableTransitions' => $this->tenantService->getAvailableStatusTransitions($tenant),
                ],
            ]);
        }

        if ($tenant->status === TenantStatus::PROVISIONING) {
            $response = Inertia::render('central/tenants/provisioning', [
                'tenant' => [
                    'id' => $tenant->id,
                ],
            ])->toResponse(request());

            $response->headers->set('X-Tenant-Status', TenantStatus::PROVISIONING->value);

            return $response;
        }

        $instituicao = $this->tenantService->getInstituicao($tenant);

        $adminUser = $this->tenantService->getTenantAdminUser($tenant);
        $supportUser = $this->tenantService->getTenantCentralSupportUser($tenant);

        $metrics = $this->getTenantMetrics($tenant);

        return Inertia::render('central/tenants/show', [
            'tenant' => [
                'id' => $tenant->id,
                'status' => $tenant->status,
                'domain' => $tenant->domains?->first()?->domain,
                'canImpersonate' => $tenant->canAccess()
                    && $supportUser !== null
                    && $tenant->domains->isNotEmpty(),
                'instituicao' => [
                    'nome' => $instituicao?->nome,
                    'sigla' => $instituicao?->sigla,
                    'tipo' => $instituicao?->tipo,
                    'user' => [
                        'nome' => $adminUser?->nome,
                        'email' => $adminUser?->email,
                    ],
                ],
            ],
            'metrics' => $metrics,
        ]);
    }

    /**
     * Exibe formulário de edição de tenant.
     *
     * Quando a instituição ainda está em configuração (dados pendentes),
     * os valores vêm dos dados pendentes e não da base do tenant.
     */
    public function edit(Tenant $tenant)
    {
        $tenant->load('domains');

        $pendingData = $tenant->pendingData()->first();
        $instituicao = $pendingData ? null : $this->tenantService->getInstituicao($tenant);
        $adminUser = $pendingData ? null : $this->tenantService->getTenantAdminUser($tenant);

        return Inertia::render('central/tenants/edit', array_merge(
            [
                'tenant' => [
                    'id' => $tenant->id,
                    'domain' => $tenant->domains?->first()?->domain ?? '',
                    'nome' => $pendingData?->nome ?? $instituicao?->nome ?? '',
                    'sigla' => $pendingData?->sigla ?? $instituicao?->sigla ?? '',
                    'tipo' => $pendingData?->tipo ?? $instituicao?->tipo ?? '',
                    'provincia' => $pendingData?->provincia ?? $tenant->provincia ?? '',
                    'municipio' => $pendingData?->municipio ?? $tenant->municipio ?? '',
                    'user_nome' => $pendingData?->user_nome ?? $adminUser?->nome ?? '',
                    'user_email' => $pendingData?->user_email ?? $adminUser?->email ?? '',
                ],
            ],
            $this->listasLocalizacao(),
        ));
    }

    /**
     * Actualiza tenant e instituição.
     */
    public function update(UpdateTenantRequest $request, Tenant $tenant)
    {
        $validated = $request->validated();

        $this->tenantService->updateInstituicao($tenant, $validated);
        $this->tenantService->updateTenantAdminUser($tenant, $validated);
        $this->tenantService->updateTenant($tenant, $validated);

        return redirect()->route('central.dashboard.tenants.show', $tenant)
            ->with('success', 'Tenant actualizado!');
    }

    /**
     * Inicia uma sessão no tenant como a conta de suporte central.
     */
    public function impersonate(Request $request, Tenant $tenant)
    {
        if (! $tenant->canAccess()) {
            return back()->with('error', 'Só é possível aceder a tenants activos ou em período de teste.');
        }

        $tenant->loadMissing('domains');
        $domain = $tenant->domains->first()?->domain;
        $supportUser = $this->tenantService->getTenantCentralSupportUser($tenant);

        if (! $domain || ! $supportUser) {
            return back()->with('error', 'O tenant ainda não tem a conta de suporte central disponível.');
        }

        $token = tenancy()->impersonate(
            $tenant,
            (string) $supportUser->getKey(),
            '/dashboard',
            'tenant',
        );

        Log::info('Central administrator started tenant impersonation.', [
            'central_user_id' => $request->user('web')?->getAuthIdentifier(),
            'tenant_id' => $tenant->getTenantKey(),
            'tenant_support_user_id' => $supportUser->getAuthIdentifier(),
            'ip' => $request->ip(),
        ]);

        $path = route('tenant.login.token', ['token' => $token->token], false);

        return Inertia::location(sprintf('%s://%s%s', $request->getScheme(), $domain, $path));
    }

    /**
     * Elimina um tenant.
     */
    public function destroy(Tenant $tenant)
    {
        $this->tenantService->deleteTenant($tenant);

        return redirect()->route('central.dashboard.tenants.index')
            ->with('success', 'Tenant eliminado!');
    }

    /**
     * Altera o status de um tenant e inicia o progresso.
     */
    public function toggleStatus(Tenant $tenant)
    {
        $validated = request()->validate([
            'status' => ['required', 'string', 'in:active,trial,suspended,archived'],
        ]);

        try {
            $this->tenantService->transitionStatus($tenant, $validated['status']);

            return back()->with('success', 'Tenant a ser ativado...');
        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao alterar status: '.$e->getMessage());
        }
    }

    /**
     * Recria a base de dados de um tenant.
     */
    public function recreateDatabase(Tenant $tenant)
    {
        try {
            $this->tenantService->recreateTenantDatabase($tenant);

            return back()->with('success', 'A base de dados será recriada...');
        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao recriar a base de dados: '.$e->getMessage());
        }
    }

    /**
     * Exibe página com a lista de todas as tabelas da base de dados do tenant
     *
     * Ordenadas por tamanho.
     */
    public function showTablesSize(Tenant $tenant)
    {
        $tenant->load('domains');
        $instituicao = $this->tenantService->getInstituicao($tenant);
        $adminUser = $this->tenantService->getTenantAdminUser($tenant);

        $metrics = $tenant->status === TenantStatus::PROVISIONING || $tenant->status === TenantStatus::PENDING
            ? []
            : $tenant->run(function () {
                $metricsService = new TenantMetricsService;

                return $metricsService->getAllTablesBySize();
            });

        return Inertia::render('central/tenants/database/details/table-size-details', [
            'tenant' => [
                'id' => $tenant->id,
                'status' => $tenant->status,
                'domain' => $tenant->domains?->first()?->domain,
                'instituicao' => [
                    'nome' => $instituicao?->nome,
                    'sigla' => $instituicao?->sigla,
                    'tipo' => $instituicao?->tipo,
                    'user' => [
                        'nome' => $adminUser?->nome,
                        'email' => $adminUser?->email,
                    ],
                ],
            ],
            'metrics' => $metrics,
        ]);
    }

    /**
     * Exibe página com a lista de todas as tabelas da base de dados do tenant
     *
     * Ordenadas por número de registos.
     */
    public function showTablesRecords(Tenant $tenant)
    {
        $tenant->load('domains');
        $instituicao = $this->tenantService->getInstituicao($tenant);
        $adminUser = $this->tenantService->getTenantAdminUser($tenant);

        $metrics = $tenant->status === TenantStatus::PROVISIONING || $tenant->status === TenantStatus::PENDING
            ? []
            : $tenant->run(function () {
                $metricsService = new TenantMetricsService;

                return $metricsService->getAllTablesByRecords();
            });

        return Inertia::render('central/tenants/database/details/table-records-details', [
            'tenant' => [
                'id' => $tenant->id,
                'status' => $tenant->status,
                'domain' => $tenant->domains?->first()?->domain,
                'instituicao' => [
                    'nome' => $instituicao?->nome,
                    'sigla' => $instituicao?->sigla,
                    'tipo' => $instituicao?->tipo,
                    'user' => [
                        'nome' => $adminUser?->nome,
                        'email' => $adminUser?->email,
                    ],
                ],
            ],
            'metrics' => $metrics,
        ]);
    }

    /**
     * Províncias e municípios de Angola, usados pelos formulários de criação e edição.
     * Se a configuração faltar, devolve listas vazias em vez de null.
     */
    private function listasLocalizacao(): array
    {
        return [
            'provincias' => config('angola.provincias') ?? [],
            'municipiosPorProvincia' => config('angola.municipios') ?? [],
        ];
    }

    private function getTenantMetrics(Tenant $tenant): array
    {
        if (in_array($tenant->status, [TenantStatus::PENDING, TenantStatus::PROVISIONING], true)) {
            return [];
        }

        return $tenant->run(function (): array {
            $metricsService = new TenantMetricsService;

            return $metricsService->getMetrics();
        });
    }
}