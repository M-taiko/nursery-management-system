<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;

/**
 * Resolves the tenant (nursery) and branch every request operates on, and
 * points the Spatie permission "team" at that tenant so role checks stay
 * inside the nursery the user belongs to.
 */
class SetTenantContext
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user === null || ! $user->is_active) {
            $this->context->forget();
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);

            return $next($request);
        }

        $tenant = $this->resolveTenant($user);

        if ($tenant === null) {
            // An authenticated user with no nursery (a legacy import or an
            // orphaned account) can't operate anywhere — every tenant-scoped
            // query and every dashboard would fail on the missing tenant.
            // Sign them out with an explanation instead of a 500.
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'هذا الحساب غير مرتبط بأي روضة — تواصل مع إدارة النظام لربطه.']);
        }

        $branch = $this->resolveBranch($user, $tenant);

        $this->context->set($tenant, $branch);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

        return $next($request);
    }

    private function resolveTenant($user): ?Tenant
    {
        if ($user->is_super_admin) {
            $sessionTenant = session('tenant_id');

            return Tenant::find($sessionTenant) ?? $user->tenant ?? Tenant::orderBy('id')->first();
        }

        return $user->tenant;
    }

    private function resolveBranch($user, Tenant $tenant): ?object
    {
        if ($user->branch_id !== null && $user->tenant_id !== null) {
            return $user->branch;
        }

        // Cross-branch staff (and super admins) choose a branch in the topbar switcher.
        $sessionBranch = session('branch_id');

        $allowed = $tenant->activeBranches()->get();

        if ($sessionBranch && $allowed->contains('id', (int) $sessionBranch)) {
            return $allowed->firstWhere('id', (int) $sessionBranch);
        }

        return $allowed->count() === 1 ? $allowed->first() : null;
    }
}
