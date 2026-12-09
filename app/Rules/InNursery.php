<?php

namespace App\Rules;

use App\Tenancy\TenantScoped;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * The id submitted must be a record of the nursery the request is made in. A
 * plain "exists" rule would accept another nursery's id and let a record here
 * point at a child, classroom or invoice that belongs to someone else.
 */
class InNursery implements ValidationRule
{
    /** @param  class-string<Model>  $model */
    public function __construct(private string $model) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $nurseryId = app(TenantContext::class)->tenantId();

        if ($nurseryId === null) {
            $fail('لا توجد روضة محددة لهذا الإجراء');

            return;
        }

        $query = $this->model::query()->whereKey($value);

        // Models without the tenant scope (a branch) are checked on their own column.
        if (! in_array(TenantScoped::class, class_uses_recursive($this->model), true)) {
            $query->where('tenant_id', $nurseryId);
        }

        if (! $query->exists()) {
            $fail('العنصر المحدد لا يتبع روضتك');
        }
    }
}
