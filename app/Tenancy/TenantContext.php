<?php

namespace App\Tenancy;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;

/**
 * Holds the tenant (nursery) and branch the current request operates on.
 * Filled by SetTenantContext for web requests and set manually by seeders
 * and console commands via runFor().
 */
class TenantContext
{
    protected ?Tenant $tenant = null;

    protected ?Branch $branch = null;

    public function set(Tenant $tenant, ?Branch $branch = null): void
    {
        $this->tenant = $tenant;
        $this->branch = $branch;
    }

    public function forget(): void
    {
        $this->tenant = null;
        $this->branch = null;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function branch(): ?Branch
    {
        return $this->branch;
    }

    public function tenantId(): ?int
    {
        return $this->tenant?->id;
    }

    public function branchId(): ?int
    {
        return $this->branch?->id;
    }

    public function isActive(): bool
    {
        return $this->tenant !== null;
    }

    /** Branches a user may operate on: none for parents, all for cross-branch staff. */
    public function branchesFor(User $user): array
    {
        if ($user->tenant_id === null) {
            return $user->is_super_admin ? $this->tenant?->branches()->get()->all() : [];
        }

        if ($user->branch_id !== null) {
            return Branch::where('id', $user->branch_id)->get()->all();
        }

        return Branch::where('tenant_id', $user->tenant_id)->orderBy('name')->get()->all();
    }

    /**
     * Run a callback as a given tenant (used by seeders and console commands,
     * where no authenticated user exists).
     */
    public function runFor(Tenant $tenant, ?Branch $branch, callable $callback): mixed
    {
        $previousTenant = $this->tenant;
        $previousBranch = $this->branch;

        $this->set($tenant, $branch);

        try {
            return $callback();
        } finally {
            if ($previousTenant instanceof Tenant) {
                $this->set($previousTenant, $previousBranch);
            } else {
                $this->forget();
            }
        }
    }
}
