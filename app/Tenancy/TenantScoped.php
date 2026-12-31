<?php

namespace App\Tenancy;

use App\Models\BusRoute;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\FeeInvoice;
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

            // Super admins are scoped like everyone else: their context is the
            // nursery they have entered, and only platform screens opt out.
            if (! $context->isActive()) {
                return;
            }

            $table = $builder->getModel()->getTable();

            // An account belongs to the active nursery by holding a role in it, or by
            // having it on its own row (legacy accounts), since one account may sit in several.
            if (static::isMembershipScoped()) {
                $builder->where(fn ($query) => $query
                    ->where("{$table}.tenant_id", $context->tenantId())
                    ->orWhereExists(fn ($sub) => static::membershipSubquery($sub, $table, $context->tenantId())));

                return;
            }

            $builder->where("{$table}.tenant_id", $context->tenantId());
        });

        static::addGlobalScope('branch', function (Builder $builder) {
            $model = $builder->getModel();

            if (! in_array('branch_id', static::tenantScopedColumns(), strict: true)) {
                return;
            }

            $context = app(TenantContext::class);

            if (! $context->isActive()) {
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

            // No branch selected: the user's own restrictions still apply,
            // but only inside the nursery their pinned branch belongs to.
            $user = Auth::user();
            $pinned = $user instanceof User ? $context->restrictedBranchId($user) : null;

            if ($pinned !== null) {
                $builder->where(fn ($q) => $q
                    ->whereNull("{$table}.branch_id")
                    ->orWhere("{$table}.branch_id", $pinned));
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
                    // A record about something (a child's attendance, a classroom's activity, a
                    // route's trip, an employee's salary) belongs to that thing's branch,
                    // whoever files it and from which view.
                    $ownerBranch = static::branchOfOwner($model);

                    if ($ownerBranch !== null) {
                        $model->branch_id = $ownerBranch;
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

    /** Models whose rows are accounts: they sit in a nursery through a role, not only through a column. */
    protected static function isMembershipScoped(): bool
    {
        return false;
    }

    /** Accounts holding a role in the given nursery, read from the role pivot. */
    protected static function membershipSubquery($query, string $table, int $nurseryId)
    {
        $pivot = config('permission.table_names.model_has_roles');

        return $query->selectRaw(1)
            ->from($pivot)
            ->whereColumn("{$pivot}.model_id", "{$table}.id")
            ->where("{$pivot}.model_type", (new static())->getMorphClass())
            ->where("{$pivot}.tenant_id", $nurseryId);
    }

    /** The branch of what the record is about, taken from the first owner it names. */
    protected static function branchOfOwner(Model $model): ?int
    {
        $owners = [
            'child_id' => Child::class,
            'classroom_id' => Classroom::class,
            'bus_route_id' => BusRoute::class,
            'fee_invoice_id' => FeeInvoice::class,
            'user_id' => User::class,
        ];

        foreach ($owners as $column => $owner) {
            if ($model->getAttribute($column) !== null) {
                $branch = $owner::query()->withoutGlobalScopes()->whereKey($model->getAttribute($column))->value('branch_id');

                if ($branch !== null) {
                    return (int) $branch;
                }
            }
        }

        return null;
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
