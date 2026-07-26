<?php

namespace App\Services;

use App\Models\SecurityAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SecurityAuditLogger
{
    public function record(string $action, ?Model $subject = null, array $properties = []): void
    {
        $user = Auth::user();

        SecurityAuditLog::create([
            'tenant_id' => $user?->tenant_id !== null ? (string) $user->tenant_id : null,
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties !== [] ? $properties : null,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }
}
