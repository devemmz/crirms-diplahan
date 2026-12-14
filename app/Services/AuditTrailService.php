<?php

namespace App\Services;

use App\Models\AuditTrail;
use App\Models\RegistryRecord;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuditTrailService
{
    /**
     * Record an immutable audit trail entry.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $module,
        string $action,
        ?RegistryRecord $record = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
        ?User $user = null,
    ): AuditTrail {
        $actor = $user ?? Auth::user();
        $request = app()->bound('request') ? request() : null;

        return AuditTrail::query()->create([
            'user_id' => $actor?->id,
            'registry_record_id' => $record?->id,
            'module' => $module,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
