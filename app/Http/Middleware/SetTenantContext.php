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

        if ($user === null) {
            $this->context->forget();
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);

            return $next($request);
        }

        // A deactivated account's live session must end here: letting the request
        // run without a tenant context would remove every tenant scope from its queries.
        // (null is a never-deactivated account, not a deactivated one.)
        if ($user->is_active === false) {
            return $this->signOut($request, 'هذا الحساب غير مفعّل — تواصل مع إدارة النظام.');
        }

        $tenant = $this->resolveTenant($user);

        if ($tenant === null) {
            // An authenticated user with no nursery (a legacy import or an
            // orphaned account) can't operate anywhere — every tenant-scoped
            // query and every dashboard would fail on the missing tenant.
            return $this->signOut($request, 'هذا الحساب غير مرتبط بأي روضة — تواصل مع إدارة النظام لربطه.');
        }

        $branch = $this->resolveBranch($user, $tenant);

        $this->context->set($tenant, $branch);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

        return $next($request);
    }

    private function signOut(Request $request, string $message)
    {
        $this->context->forget();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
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
