<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Platform screens (every nursery at once) are open to platform super admins only. */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless((bool) $request->user()?->is_super_admin, 403);

        return $next($request);
    }
}
