<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public static function log(string $action, ?Model $subject = null, array $payload = []): AuditLog
    {
        // Never persist secrets in audit payloads.
        $scrubbed = collect($payload)->map(fn ($value) => $value)->forget(['password', 'token', 'secret', 'documents'])->all();

        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'payload' => $scrubbed,
            'ip_address' => Request::ip(),
        ]);
    }
}
