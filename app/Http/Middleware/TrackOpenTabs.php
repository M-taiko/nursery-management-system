<?php

namespace App\Http\Middleware;

use App\Support\Nav;
use Closure;
use Illuminate\Http\Request;

/**
 * Keeps the topbar's open-page tabs in the session, keyed by URL hash:
 * most recently used first, capped at eight. POST /tabs/{key}/close removes
 * an entry; the DOM removal is handled by ZadUI itself.
 */
class TrackOpenTabs
{
    private const MAX_TABS = 8;

    private const EXCLUDED = [
        'dashboard', 'login', 'register', 'logout', 'password.*',
        'verification.*', 'profile.*', 'notifications.*',
        'admin.attendance.kiosk', 'locale.switch', 'branch.switch', 'tabs.close',
    ];

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();

        if ($route?->getName() !== null
            && $request->isMethod('GET')
            && ! $request->expectsJson()
            && ! $request->routeIs(...self::EXCLUDED)) {

            $key = md5($request->fullUrl());
            $tabs = collect(session('zad_tabs', []))->except($key)->all();

            // Title follows the breadcrumb page label of this request.
            $title = app(Nav::class)->crumbs()[1]['label'] ?? 'صفحة';

            session(['zad_tabs' => array_slice(
                [$key => ['title' => $title, 'url' => $request->fullUrl()]] + $tabs,
                0,
                self::MAX_TABS,
                true
            )]);
        }

        return $next($request);
    }
}
