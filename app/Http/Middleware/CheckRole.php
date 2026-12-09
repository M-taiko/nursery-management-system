<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\RoleMiddleware;

/**
 * Spatie's role check with one addition: platform super admins pass every
 * role gate (their access is data-scoped by the tenant context, not roles).
 */
class CheckRole extends RoleMiddleware
{
    public function handle($request, Closure $next, $roles, $guard = null)
    {
        $user = $request->user();

        if ($user?->is_super_admin) {
            // The parent portal is one parent's view of their own children: an owner who is nobody's parent has no business in it.
            return str_contains($roles, 'Parent') && ! $user->hasRole('Parent') ? abort(403) : $next($request);
        }

        return parent::handle($request, $next, $roles, $guard);
    }
}
