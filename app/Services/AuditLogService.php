<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;

class AuditLogService
{
    public static function log(
        string $action,
        string $module,
        string $description,
        ?User $user = null,
        ?array $properties = null
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $user?->id ?? auth()->id(),
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'properties' => $properties,
            'created_at' => now(),
        ]);
    }
}

