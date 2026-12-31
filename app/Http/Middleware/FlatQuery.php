<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Every filter in a page address is a single value: "?search[]=x" is a mangled link, read as no filter at all. */
class FlatQuery
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')) {
            $request->query->replace(array_filter($request->query->all(), fn ($value) => ! is_array($value)));
        }

        return $next($request);
    }
}
