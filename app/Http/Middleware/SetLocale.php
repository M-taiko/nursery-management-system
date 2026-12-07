<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale')
            ?? $request->user()?->tenant?->locale
            ?? config('app.locale');

        if (in_array($locale, ['ar', 'en'], strict: true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
