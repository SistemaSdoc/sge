<?php

namespace App\Models\Central;

use App\Enums\TenantStatus;
use App\Models\Tenant\Instituicao;
use App\Traits\HasSearch;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains, HasSearch;

    protected array $searchable = [
        'id',
        'instituicao_nome',
        'instituicao_tipo',
        'domains.domain',
    ];

    protected $casts = [
        'status' => TenantStatus::class,
        'provisioning_started_at' => 'datetime',
        'provisioning_finished_at' => 'datetime',
    ];

    public static function getCustomColumns(): array
    {
        return [
            ...parent::getCustomColumns(),
            'instituicao_id',
            'admin_user_id',
            'status',
            'instituicao_nome',
            'provisioning_target_status',
            'provisioning_attempts',
            'provisioning_error',
            'provisioning_started_at',
            'provisioning_finished_at',
        ];
    }

    public function instituicao(): HasOne
    {
        return $this->hasOne(Instituicao::class, 'tenant_id', 'id');
    }

    public function pendingData(): HasOne
    {
        return $this->hasOne(PendingTenantData::class, 'tenant_id', 'id');
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::ACTIVE;
    }

    public function canAccess(): bool
    {
        return $this->status->canAccess();
    }

    /**
     * Run a callback in this tenant and restore the previous context on failure.
     */
    public function runSafely(callable $callback): mixed
    {
        $originalTenant = tenancy()->tenant;

        try {
            return $this->run($callback);
        } finally {
            $currentTenant = tenancy()->tenant;

            if ($originalTenant) {
                if ((string) $currentTenant?->getTenantKey() !== (string) $originalTenant->getTenantKey()) {
                    tenancy()->initialize($originalTenant);
                }
            } elseif ($currentTenant) {
                tenancy()->end();
            }
        }
    }
}
