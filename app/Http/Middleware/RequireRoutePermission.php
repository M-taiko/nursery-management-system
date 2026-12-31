<?php

namespace App\Http\Middleware;

use App\Support\RoutePermissions;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;

/** Turns away whoever lacks the permission the requested admin page or action needs. */
class RequireRoutePermission
{
    /** The one admin page that spans every nursery: an owner reads it without entering any of them. */
    private const PLATFORM_WIDE = ['admin.audit.index'];

    public function handle(Request $request, Closure $next)
    {
        $routeName = $request->route()?->getName() ?? '';
        $user = $request->user();

        // Nursery pages work on one nursery's data. An owner standing outside
        // every nursery would otherwise see them all mixed together.
        if ($user?->is_super_admin && ! app(TenantContext::class)->isActive()
            && (str_starts_with($routeName, 'admin.') && ! in_array($routeName, self::PLATFORM_WIDE, strict: true)
                || str_starts_with($routeName, 'teacher.'))) {
            return redirect()->route('platform.overview')->with('error', 'ادخل روضة أولاً لتعمل على صفحاتها');
        }

        // The admin area is staff territory: a parent's view permissions belong to the parent portal only.
        if ($user !== null && ! $user->is_super_admin && str_starts_with($routeName, 'admin.') && $user->hasRole('Parent')) {
            abort(403);
        }

        $permissions = RoutePermissions::for($routeName);

        // A staff page nobody gave a rule is closed, not open to everyone.
        if ($permissions === null && $user !== null && ! $user->is_super_admin
            && (str_starts_with($routeName, 'admin.') || str_starts_with($routeName, 'teacher.'))) {
            abort(403);
        }

        if ($permissions === null || $user?->canAny($permissions)) {
            return $next($request);
        }

        abort(403);
    }
}
