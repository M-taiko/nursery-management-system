<?php

namespace App\Tenancy;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Holds the tenant (nursery) and branch the current request operates on.
 * Filled by SetTenantContext for web requests and set manually by seeders
 * and console commands via runFor().
 */
class TenantContext
{
    protected ?Tenant $tenant = null;

    protected ?Branch $branch = null;

    /** @var array<int, int|null> branch id => its nursery, looked up once per request */
    protected array $branchNurseries = [];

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

    /**
     * The branch an account is pinned to inside the active nursery: its own
     * branch, when that branch belongs to the nursery it is working in now —
     * one account may sit in several nurseries, and a branch in one says
     * nothing about the others.
     */
    public function restrictedBranchId(User $user): ?int
    {
        if ($user->branch_id === null || $this->tenant === null) {
            return null;
        }

        if (! array_key_exists($user->branch_id, $this->branchNurseries)) {
            $this->branchNurseries[$user->branch_id] = Branch::whereKey($user->branch_id)->value('tenant_id');
        }

        return (int) $this->branchNurseries[$user->branch_id] === $this->tenant->id ? $user->branch_id : null;
    }

    /** Branches a user may operate on in the active nursery: their pinned branch, else all of it. */
    public function branchesFor(User $user): array
    {
        if ($this->tenant === null) {
            return [];
        }

        $pinned = $this->restrictedBranchId($user);

        if ($pinned !== null) {
            return Branch::whereKey($pinned)->get()->all();
        }

        $belongsToNursery = $user->is_super_admin
            || app(NurseryMembership::class)->belongs($user, $this->tenant->id);

        return $belongsToNursery ? $this->tenant->branches()->orderBy('name')->get()->all() : [];
    }

    /**
     * The branch a cross-branch user's new rows are filed under when none is
     * active: their pinned branch, else the nursery's first active branch.
     */
    public function workingBranchId(): ?int
    {
        $user = Auth::user();

        if ($user instanceof User && $this->restrictedBranchId($user) !== null) {
            return $this->restrictedBranchId($user);
        }

        return $this->tenant?->activeBranches()->orderBy('id')->value('id');
    }

    /** The nurseries offered in the user menu: every open nursery for a platform owner, else the account's own. */
    public function nurseryOptions(User $user): Collection
    {
        $nurseries = Tenant::query()->where('is_active', true)->orderBy('name');

        return $user->is_super_admin
            ? $nurseries->get()
            : $nurseries->whereIn('id', app(NurseryMembership::class)->nurseryIds($user)->all())->get();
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
