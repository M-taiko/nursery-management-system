<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Applies tenant and branch isolation to a model:
 *
 * - SELECT: rows are limited to the active tenant (super admins and
 *   tenant-less commands see everything), and to the branches the current
 *   user may access.
 * - INSERT: tenant_id (and branch_id when the table has one) is stamped
 *   from the active context.
 */
trait TenantScoped
{
    protected static array $tenantScopedColumns = [];

    protected static array $branchRequired = [];

    public static function bootTenantScoped(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $context = app(TenantContext::class);

            if (! $context->isActive() || static::currentUserIsSuperAdmin()) {
                return;
            }

            $builder->where($builder->getModel()->getTable() . '.tenant_id', $context->tenantId());
        });

        static::addGlobalScope('branch', function (Builder $builder) {
            $model = $builder->getModel();

            if (! in_array('branch_id', static::tenantScopedColumns(), strict: true)) {
                return;
            }

            $context = app(TenantContext::class);

            if (! $context->isActive() || static::currentUserIsSuperAdmin()) {
                return;
            }

            $table = $model->getTable();

            // Rows with a NULL branch are tenant-wide (plans, cross-branch
            // staff) and stay visible whichever branch is active.
            if ($context->branchId() !== null) {
                $builder->where(fn ($q) => $q
                    ->whereNull("{$table}.branch_id")
                    ->orWhere("{$table}.branch_id", $context->branchId()));

                return;
            }

            // No branch selected: the user's own restrictions still apply.
            $user = Auth::user();
            if ($user instanceof User && $user->branch_id !== null) {
                $builder->where(fn ($q) => $q
                    ->whereNull("{$table}.branch_id")
                    ->orWhere("{$table}.branch_id", $user->branch_id));
            }
        });

        static::creating(function (Model $model) {
            $context = app(TenantContext::class);

            if ($context->isActive()) {
                if (in_array('tenant_id', static::tenantScopedColumns(), strict: true)
                    && $model->tenant_id === null) {
                    $model->tenant_id = $context->tenantId();
                }

                if (in_array('branch_id', static::tenantScopedColumns(), strict: true) && $model->branch_id === null) {
                    // A child's record (attendance, care log, subscription…) belongs
                    // to the child's branch, whoever files it and from which view.
                    $childBranch = $model->child_id !== null
                        ? Child::query()->withoutGlobalScopes()->whereKey($model->child_id)->value('branch_id')
                        : null;

                    if ($childBranch !== null) {
                        $model->branch_id = $childBranch;
                    } elseif (static::branchIsRequired()) {
                        // In the "all branches" view there is no active branch;
                        // a row that must belong to one is filed under the user's
                        // working branch instead of failing the NOT NULL column.
                        $model->branch_id = $context->branchId() ?? $context->workingBranchId();
                    }
                }
            }
        });
    }

    /** Whether the table's branch_id column rejects NULL (rows that must sit in one branch). */
    protected static function branchIsRequired(): bool
    {
        $class = static::class;

        if (! array_key_exists($class, static::$branchRequired)) {
            $column = collect(Schema::getColumns((new $class())->getTable()))
                ->firstWhere('name', 'branch_id');

            static::$branchRequired[$class] = $column !== null && $column['nullable'] === false;
        }

        return static::$branchRequired[$class];
    }

    protected static function currentUserIsSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->is_super_admin;
    }

    /** Columns this model carries for tenant scoping, cached per class. */
    protected static function tenantScopedColumns(): array
    {
        $class = static::class;

        if (! array_key_exists($class, static::$tenantScopedColumns)) {
            static::$tenantScopedColumns[$class] = collect(
                Schema::getColumnListing((new $class())->getTable())
            )->intersect(['tenant_id', 'branch_id'])->values()->all();
        }

        return static::$tenantScopedColumns[$class];
    }

    /** Query without the tenant scope (platform tooling only). */
    public static function allTenants(): Builder
    {
        return static::query()->withoutGlobalScopes(['tenant', 'branch']);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
