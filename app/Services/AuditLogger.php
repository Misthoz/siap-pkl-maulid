<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function log(
        string $action,
        string $description,
        ?Model $target = null,
        array $properties = [],
        ?User $actor = null
    ): AuditLog {
        $user = $actor ?? Auth::user();
        $request = request();

        $sanitizedProperties = collect($properties)
            ->reject(fn ($_, $key) => in_array((string) $key, ['password', 'password_confirmation', 'token'], true))
            ->all();

        return AuditLog::create([
            'user_id' => $user?->id,
            'actor_name' => $user?->name ?? 'Sistem',
            'actor_role' => $user?->role,
            'action' => $action,
            'target_type' => $target ? class_basename($target) : null,
            'target_id' => $target?->getKey(),
            'description' => $description,
            'properties' => $sanitizedProperties !== [] ? $sanitizedProperties : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
