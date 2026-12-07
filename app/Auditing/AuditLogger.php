<?php

namespace App\Auditing;

use App\Models\AuditLog;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /** Attributes never persisted in an audit trail. */
    private const HIDDEN = ['password', 'remember_token', 'avatar'];

    /** Seeders turn this off so demo data does not flood the audit trail. */
    public static bool $enabled = true;

    public static function record(string $action, ?Model $model, array $old, array $new): void
    {
        if (! static::$enabled) {
            return;
        }

        try {
            $context = app(TenantContext::class);
            $user = Auth::user();

            AuditLog::create([
                'tenant_id' => $model->tenant_id ?? $context->tenantId(),
                'branch_id' => $model->branch_id ?? $context->branchId(),
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'action' => $action,
                'auditable_type' => $model?->getMorphClass(),
                'auditable_id' => $model?->getKey(),
                'old_values' => static::clean($old),
                'new_values' => static::clean($new),
                'ip_address' => static::ip(),
                'user_agent' => static::agent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // The audit trail must never break the business action it observes.
        }
    }

    public static function event(string $action, string $description = ''): void
    {
        static::record($action, null, [], $description !== '' ? ['description' => $description] : []);
    }

    private static function clean(array $values): array
    {
        return collect($values)
            ->except(self::HIDDEN)
            ->map(fn ($value) => is_array($value) ? json_encode($value) : (string) $value)
            ->all();
    }

    private static function ip(): ?string
    {
        return app()->bound(Request::class) ? app(Request::class)->ip() : null;
    }

    private static function agent(): ?string
    {
        $agent = app()->bound(Request::class) ? app(Request::class)->userAgent() : null;

        return $agent ? mb_substr($agent, 0, 500) : null;
    }
}
