<?php

namespace App\Services\Tenant;

use App\Models\Tenant\AuditEvent;
use App\Models\Tenant\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TenantAuditLogger
{
    /**
     * @param  array<string, mixed>  $changes
     */
    public function record(
        Request $request,
        User $actor,
        string $action,
        ?Model $subject = null,
        ?string $subjectLabel = null,
        array $changes = [],
    ): AuditEvent {
        $tenant = tenancy()->tenant;

        return AuditEvent::query()->create([
            'tenant_id' => $tenant === null ? null : (string) $tenant->getTenantKey(),
            'actor_id' => (string) $actor->getKey(),
            'actor_name' => $actor->nome,
            'actor_email' => $actor->email,
            'action' => $action,
            'subject_type' => $subject === null ? null : class_basename($subject),
            'subject_id' => $subject === null ? null : (string) $subject->getKey(),
            'subject_label' => $subjectLabel === null ? null : Str::limit($subjectLabel, 255, ''),
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() === null
                ? null
                : Str::limit($request->userAgent(), 1000, ''),
            'occurred_at' => now(),
        ]);
    }
}
