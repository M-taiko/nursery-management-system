<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;

/**
 * Spatie's permission check with one addition: platform super admins pass
 * every permission gate.
 */
class CheckPermission extends PermissionMiddleware
{
    public function handle($request, Closure $next, $permissions, $guard = null)
    {
        $user = $request->user();

        if ($user?->is_super_admin) {
            return $next($request);
        }

        return parent::handle($request, $next, $permissions, $guard);
    }
}
