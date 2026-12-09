<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use App\Tenancy\NurseryMembership;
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

        // An account with several open nurseries picks one before any page:
        // typing a URL must not land it in a nursery it did not choose.
        if (! $user->is_super_admin && session('tenant_id') === null
            && ! $request->routeIs('nursery.select', 'nursery.switch', 'logout')
            && $this->context->nurseryOptions($user)->count() > 1) {
            return redirect()->route('nursery.select');
        }

        $tenant = $this->resolveTenant($user);

        // The platform owner may stand outside every nursery and work on the platform alone.
        if ($tenant === null) {
            if ($user->is_super_admin) {
                $this->context->forget();
                app(PermissionRegistrar::class)->setPermissionsTeamId(null);

                return $next($request);
            }

            // No nursery to work in: either the account belongs to none, or every
            // nursery it belongs to is suspended. Either way no page would have data for it.
            $belongsSomewhere = $user->tenant_id !== null || app(NurseryMembership::class)->nurseryIds($user)->isNotEmpty();

            return $belongsSomewhere
                ? $this->signOut($request, 'كل الحضانات المرتبطة بهذا الحساب موقوفة — تواصل مع إدارة النظام.')
                : $this->signOut($request, 'هذا الحساب غير مرتبط بأي روضة — تواصل مع إدارة النظام لربطه.');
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

    /**
     * The nursery this request works in: the one chosen at login or from the
     * user menu while it is still open, else the account's home nursery, else
     * its only other nursery. Read per request, never from a relation cached
     * on the user: a suspension must bite on the next request.
     */
    private function resolveTenant($user): ?Tenant
    {
        // The owner chose to stand outside every nursery: not even the account's own nursery pulls them back in.
        if ($user->is_super_admin && session('outside_nursery') === true) {
            return null;
        }

        $membership = app(NurseryMembership::class);
        $mayEnter = fn (?Tenant $nursery): bool => $nursery !== null && ($user->is_super_admin || $membership->belongs($user, $nursery->id));

        $chosen = $this->openNursery(Tenant::find(session('tenant_id')), $user);
        $home = $this->openNursery(Tenant::find($user->tenant_id), $user);

        if ($chosen !== null) {
            return $chosen;
        }

        if ($home !== null) {
            return $home;
        }

        // Every nursery the account chose is closed to it: fall back to one that is open.
        foreach ($membership->nurseryIds($user) as $nurseryId) {
            $nursery = $this->openNursery(Tenant::find($nurseryId), $user);

            if ($nursery !== null) {
                return $nursery;
            }
        }

        return null;
    }

    /** A nursery the account may work in right now: one it belongs to, that is not suspended. */
    private function openNursery(?Tenant $nursery, $user): ?Tenant
    {
        if ($nursery === null) {
            return null;
        }

        if ($user->is_super_admin) {
            return $nursery;
        }

        $membership = app(NurseryMembership::class);

        if (! $membership->belongs($user, $nursery->id)) {
            return null;
        }

        // A suspended nursery closes its doors; the platform owner may still enter to fix things.
        return $nursery->is_active ? $nursery : null;
    }

    private function resolveBranch($user, Tenant $tenant): ?object
    {
        // The account's own branch restricts it inside that branch's nursery only.
        if ($user->branch_id !== null && $user->branch?->tenant_id === $tenant->id) {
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
