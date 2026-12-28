<?php

declare(strict_types=1);

namespace App\Services\Central;

use App\Enums\TenantStatus;
use App\Events\TenantActivated;
use App\Jobs\ProvisionTenantJob;
use App\Models\Central\PendingTenantData;
use App\Models\Central\Tenant;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\InstituicaoCurso;
use App\Models\Tenant\User;
use App\Notifications\TenantPendenteNotification;
use App\Services\Tenant\TenantUrlGenerator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Stancl\Tenancy\Exceptions\TenantDatabaseDoesNotExistException;

class TenantService
{
    /** Chave da cache usada pelo RelatorioNacionalService. */
    private const CACHE_RELATORIO_NACIONAL = 'relatorio-nacional.tenants';

    public function __construct(private readonly TenantUrlGenerator $tenantUrlGenerator) {}

    /**
     * Lista tenants com as instituições carregadas.
     */
    public function getTenantsWithInstituicoes(?string $search = null, ?string $tipo = null): LengthAwarePaginator
    {
        return Tenant::query()
            ->with('domains')
            ->search($search)
            ->when(
                in_array($tipo, ['colegio', 'instituto'], true),
                fn ($query) => $query->where('instituicao_tipo', $tipo)
            )
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Tenant $tenant): Tenant => $tenant->setRelation(
                'instituicao',
                $this->getInstituicao($tenant),
            ));
    }

    /**
     * Obtém a instituição de um tenant.
     */
    public function getInstituicao(Tenant $tenant): ?Instituicao
    {
        if (! $tenant->instituicao_id) {
            return null;
        }

        try {
            return $tenant->run(fn (): ?Instituicao => Instituicao::query()->find($tenant->instituicao_id));
        } catch (TenantDatabaseDoesNotExistException|QueryException $exception) {
            if (! $this->isMissingTenantDatabase($exception)) {
                throw $exception;
            }

            Log::warning('Tenant database unavailable while reading institution.', [
                'tenant_id' => $tenant->getTenantKey(),
                'exception' => $exception,
            ]);

            return null;
        }
    }

    /**
     * Obtém o usuário administrador de um tenant.
     */
    public function getTenantAdminUser(Tenant $tenant): ?User
    {
        if (! $tenant->admin_user_id) {
            return null;
        }

        try {
            return $tenant->run(fn (): ?User => User::query()->find($tenant->admin_user_id));
        } catch (TenantDatabaseDoesNotExistException|QueryException $exception) {
            if (! $this->isMissingTenantDatabase($exception)) {
                throw $exception;
            }

            Log::warning('Tenant database unavailable while reading administrator.', [
                'tenant_id' => $tenant->getTenantKey(),
                'exception' => $exception,
            ]);

            return null;
        }
    }

    /**
     * Obtém a conta de suporte central criada na base do tenant.
     */
    public function getTenantCentralSupportUser(Tenant $tenant): ?User
    {
        try {
            return $tenant->run(fn (): ?User => User::query()
                ->where('email', User::CENTRAL_SUPPORT_EMAIL)
                ->first());
        } catch (TenantDatabaseDoesNotExistException|QueryException $exception) {
            if (! $this->isMissingTenantDatabase($exception)) {
                throw $exception;
            }

            Log::warning('Tenant database unavailable while reading central support account.', [
                'tenant_id' => $tenant->getTenantKey(),
                'exception' => $exception,
            ]);

            return null;
        }
    }

    /**
     * Lista tenants disponíveis para tutela externa.
     *
     * @return array<int, array{id: string, nome: string}>
     */
    public function getAvailableTutors(string $currentTenantId, ?string $cursoId = null): array
    {
        return Tenant::query()
            ->where('id', '!=', $currentTenantId)
            ->whereIn('status', [TenantStatus::ACTIVE, TenantStatus::TRIAL])
            ->get()
            ->map(function (Tenant $tenant): array {
                $instituicao = $this->getInstituicao($tenant);

                return [
                    'id' => (string) $tenant->getTenantKey(),
                    'nome' => $instituicao?->nome ?? (string) $tenant->getTenantKey(),
                    'tipo' => $instituicao?->tipo,
                ];
            })
            ->filter(fn (array $tenant): bool => $tenant['tipo'] === 'instituto')
            ->filter(function (array $tenant) use ($cursoId): bool {
                if (! $cursoId) {
                    return true;
                }

                return $this->tutorOffersCourse($tenant['id'], $cursoId);
            })
            ->values()
            ->all();
    }

    /**
     * Confirma que um instituto activo oferece o curso indicado.
     */
    public function tutorOffersCourse(string $tenantId, string $cursoId): bool
    {
        $tenant = Tenant::query()
            ->whereKey($tenantId)
            ->whereIn('status', [TenantStatus::ACTIVE, TenantStatus::TRIAL])
            ->first();

        if (! $tenant) {
            return false;
        }

        return (bool) $tenant->run(
            fn (): bool => InstituicaoCurso::query()
                ->where('curso_id', $cursoId)
                ->whereHas('instituicao', fn ($query) => $query->where('tipo', 'instituto'))
                ->exists()
        );
    }

    private function isMissingTenantDatabase(TenantDatabaseDoesNotExistException|QueryException $exception): bool
    {
        if ($exception instanceof TenantDatabaseDoesNotExistException) {
            return true;
        }

        return $exception->getConnectionName() === 'tenant'
            && in_array($exception->getCode(), ['42S02', '42P01'], true);
    }

    /**
     * Limpa a cache do relatório estatístico nacional.
     */
    private function limparCacheRelatorioNacional(): void
    {
        Cache::forget(self::CACHE_RELATORIO_NACIONAL);
    }

    /**
     * Cria um novo tenant com domínio e dados pendentes.
     *
     * @param  array<string, mixed>  $data  Com chave 'domain'
     */
    public function createTenant(array $data): Tenant
    {
        $tenant = DB::transaction(function () use ($data): Tenant {
            $subdomain = $data['domain'];
            $baseDomain = config('app.domain');
            $domain = "{$subdomain}.{$baseDomain}";

            $tenant = Tenant::create([
                'id' => $subdomain,
                'status' => TenantStatus::PENDING,
                'instituicao_nome' => $data['nome'],
                'instituicao_tipo' => $data['tipo'],
                'provincia' => $data['provincia'],
                'municipio' => $data['municipio'],
            ]);

            $tenant->domains()->create([
                'domain' => $domain,
            ]);

            PendingTenantData::create([
                'tenant_id' => $tenant->id,
                'nome' => $data['nome'],
                'sigla' => $data['sigla'],
                'tipo' => $data['tipo'],
                'status' => true,
                'user_nome' => $data['user_nome'],
                'user_email' => $data['user_email'],
            ]);

            return $tenant->load('domains');
        });

        $this->limparCacheRelatorioNacional();

        Notification::route('mail', [
            $data['user_email'] => $data['user_nome'],
        ])->notify(new TenantPendenteNotification(
            nomeInstituicao: $data['nome'],
            nomeUser: $data['user_nome'],
            subdomain: $data['domain'],
            url: $this->tenantUrlGenerator->route(
                'tenant.login',
                domain: $tenant->domains()->value('domain'),
            ),
            sigla: $data['sigla'],
        ));

        return $tenant;
    }

    /**
     * Guarda dados da instituição temporariamente até o tenant ser activado.
     *
     * @param  array<string, mixed>  $data  Dados da instituição e admin
     */
    public function savePendingTenantData(Tenant $tenant, array $data): void
    {
        DB::transaction(function () use ($tenant, $data) {
            PendingTenantData::create([
                'tenant_id' => $tenant->id,
                'nome' => $data['nome'],
                'sigla' => $data['sigla'],
                'tipo' => $data['tipo'],
                'status' => true,
                'user_nome' => $data['user_nome'],
                'user_email' => $data['user_email'],
            ]);
        });
    }

    /**
     * Actualiza a instituição de um tenant.
     *
     * @param  array<string, mixed>  $data  Campos a actualizar
     */
    public function updateInstituicao(Tenant $tenant, array $data): void
    {
        $pendingData = PendingTenantData::query()
            ->where('tenant_id', $tenant->id)
            ->first();

        if ($pendingData) {
            $pendingData->update(array_intersect_key($data, array_flip([
                'nome',
                'sigla',
                'tipo',
            ])));

            return;
        }

        $instituicao = $this->getInstituicao($tenant);

        if ($instituicao) {
            $tenant->run(fn () => $instituicao->update($data));
        }
    }

    /**
     * Actualiza o nome e email do administrador do tenant.
     *
     * @param  array<string, mixed>  $data  Campos do administrador
     */
    public function updateTenantAdminUser(Tenant $tenant, array $data): void
    {
        $pendingData = PendingTenantData::query()
            ->where('tenant_id', $tenant->id)
            ->first();

        if ($pendingData) {
            $pendingData->update(array_intersect_key($data, array_flip([
                'user_nome',
                'user_email',
            ])));

            return;
        }

        $adminUser = $this->getTenantAdminUser($tenant);

        if ($adminUser) {
            $adminData = array_filter([
                'nome' => $data['user_nome'] ?? null,
                'email' => $data['user_email'] ?? null,
            ], static fn (mixed $value): bool => $value !== null);

            $tenant->run(fn () => $adminUser->update($adminData));
        }
    }

    /**
     * Actualiza registo central do tenant.
     *
     * @param  array<string, mixed>  $data  Com chave 'domain'
     */
    public function updateTenant(Tenant $tenant, array $data): Tenant
    {
        $tenant = DB::transaction(function () use ($tenant, $data) {
            if (isset($data['domain']) && $data['domain'] !== $tenant->domains->first()?->domain) {
                $tenant->domains()->delete();

                $tenant->domains()->create([
                    'domain' => $data['domain'],
                ]);
            }

            $localizacao = Arr::only($data, ['provincia', 'municipio']);

            if ($localizacao !== []) {
                $tenant->update($localizacao);
            }

            return $tenant->fresh()->load('domains');
        });

        $this->limparCacheRelatorioNacional();

        return $tenant;
    }

    /**
     * Elimina um tenant e recursos associados.
     *
     * @throws \Exception
     */
    public function deleteTenant(Tenant $tenant): bool
    {
        $apagado = DB::transaction(function () use ($tenant) {
            PendingTenantData::where('tenant_id', $tenant->id)->delete();

            // Apaga domínios
            $tenant->domains()->delete();

            // Apaga tenant
            return $tenant->delete();
        });

        $this->limparCacheRelatorioNacional();

        return $apagado;
    }

    /**
     * Faz transição de status do tenant (PENDING para TRIAL, TRIAL para ACTIVE, etc).
     *
     * @throws \Exception
     */
    public function transitionStatus(Tenant $tenant, string $newStatus): void
    {
        DB::transaction(function () use ($tenant, $newStatus) {
            $tenant = Tenant::query()->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $oldStatus = $tenant->status->value;

            match ([$oldStatus, $newStatus]) {
                // PENDING para TRIAL ou PENDING para ACTIVE
                ['pending', 'trial'], ['pending', 'active'] => $this->activateTenant($tenant, $newStatus),

                // FAILED para TRIAL ou FAILED para ACTIVE (retry do provisionamento)
                ['failed', 'trial'], ['failed', 'active'] => $this->activateTenant($tenant, $newStatus),

                // TRIAL para ACTIVE
                ['trial', 'active'] => $this->convertTrialToActive($tenant),

                // TRIAL para SUSPENDED
                ['trial', 'suspended'] => $this->suspendTenant($tenant),

                // ACTIVE para SUSPENDED
                ['active', 'suspended'] => $this->suspendTenant($tenant),

                // SUSPENDED para ACTIVE
                ['suspended', 'active'] => $this->reactivateTenant($tenant),

                default => throw new \LogicException("Transição de status inválida: {$oldStatus} para {$newStatus}."),
            };
        });

        $this->limparCacheRelatorioNacional();
    }

    /**
     * Apaga e recria a base de dados de um tenant mediante acção explícita.
     */
    public function recreateTenantDatabase(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant): void {
            $tenant = Tenant::query()->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($tenant->status, [TenantStatus::ACTIVE, TenantStatus::TRIAL, TenantStatus::FAILED], true)) {
                throw new \LogicException('Só é possível recriar a base de um tenant activo, em teste ou falhado.');
            }

            $this->preserveTenantProvisioningData($tenant);

            $targetStatus = $tenant->status === TenantStatus::FAILED
                ? ($tenant->provisioning_target_status ?? TenantStatus::ACTIVE->value)
                : $tenant->status->value;

            $tenant->update([
                'status' => TenantStatus::PROVISIONING,
                'provisioning_target_status' => $targetStatus,
                'provisioning_attempts' => $tenant->provisioning_attempts + 1,
                'provisioning_error' => null,
                'provisioning_started_at' => now(),
                'provisioning_finished_at' => null,
            ]);

            ProvisionTenantJob::dispatch($tenant, recreateDatabase: true)->afterCommit();
        });
    }

    /**
     * Preserva os dados mínimos necessários para recriar a instituição e o administrador.
     */
    private function preserveTenantProvisioningData(Tenant $tenant): void
    {
        if (PendingTenantData::where('tenant_id', $tenant->id)->exists()) {
            return;
        }

        $instituicao = $this->getInstituicao($tenant);
        $adminUser = $this->getTenantAdminUser($tenant);

        if (! $instituicao || ! $adminUser) {
            throw new \LogicException('Não foi possível preservar os dados da instituição antes de recriar a base.');
        }

        PendingTenantData::create([
            'tenant_id' => $tenant->id,
            'nome' => $instituicao->nome,
            'sigla' => $instituicao->sigla,
            'tipo' => $instituicao->tipo,
            'status' => $instituicao->status,
            'user_nome' => $adminUser->nome,
            'user_email' => $adminUser->email,
        ]);
    }

    /**
     * Activa tenant e dispara event para jobs (BD, migrações, seed, instituição).
     *
     * @throws ModelNotFoundException
     */
    private function activateTenant(Tenant $tenant, string $status): void
    {
        $tenant->update([
            'status' => TenantStatus::PROVISIONING,
            'provisioning_target_status' => $status,
            'provisioning_attempts' => $tenant->provisioning_attempts + 1,
            'provisioning_error' => null,
            'provisioning_started_at' => now(),
            'provisioning_finished_at' => null,
        ]);

        TenantActivated::dispatch($tenant);
    }

    /**
     * Converte tenant de TRIAL para ACTIVE.
     */
    private function convertTrialToActive(Tenant $tenant): void
    {
        $tenant->update([
            'status' => TenantStatus::ACTIVE,
            'trial_ends_at' => null,
        ]);
    }

    /**
     * Suspende um tenant (bloqueia acesso a funcionalidades).
     */
    private function suspendTenant(Tenant $tenant): void
    {
        $tenant->update([
            'status' => TenantStatus::SUSPENDED,
            'suspended_at' => now(),
        ]);
    }

    /**
     * Reactiva um tenant suspenso.
     */
    private function reactivateTenant(Tenant $tenant): void
    {
        $tenant->update([
            'status' => TenantStatus::ACTIVE,
            'suspended_at' => null,
            'trial_ends_at' => null,
        ]);
    }

    /**
     * Retorna transições de status válidas para o tenant actual.
     *
     * @return array<string, string>
     */
    public function getAvailableStatusTransitions(Tenant $tenant): array
    {
        return match ($tenant->status->value) {
            'pending' => [
                'active' => 'Activar',
                'trial' => 'Activar Período de Teste (14 dias)',
            ],
            'trial' => [
                'active' => 'Activar',
                'suspended' => 'Cancelar Teste',
            ],
            'active' => [
                'suspended' => 'Suspender',
            ],
            'suspended' => [
                'active' => 'Reactivar',
            ],
            'provisioning' => [],
            'failed' => [
                'active' => 'Tentar activar novamente',
                'trial' => 'Tentar activar em período de teste',
            ],
            'archived' => [],
        };
    }

    /**
     * Retorna lista de todos os statuses disponíveis.
     *
     * @return array<int, array<string, string>>
     */
    public function getAvailableStatuses(): array
    {
        return array_map(fn (TenantStatus $status) => [
            'value' => $status->value,
            'label' => $status->label(),
        ], TenantStatus::cases());
    }
}
