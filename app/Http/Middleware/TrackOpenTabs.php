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
        'admin.attendance.kiosk', 'locale.switch', 'branch.switch', 'nursery.select', 'nursery.switch', 'tabs.close',
        'storage.image',
    ];

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();

        $response = $next($request);

        // Only a page that actually opened becomes a tab: a refused or redirected visit must not leave a dead tab behind.
        if ($route?->getName() !== null
            && $request->isMethod('GET')
            && ! $request->expectsJson()
            && $response->getStatusCode() === 200
            && ! $request->routeIs(...self::EXCLUDED)) {

            // One tab per sidebar page: create / edit / show URLs resolve to
            // their list page instead of piling up same-titled tabs.
            $page = app(Nav::class)->currentPage();
            $tabUrl = $page !== null ? route($page['route']) : $request->fullUrl();

            $key = md5($tabUrl);
            $tabs = collect(session('zad_tabs', []))->except($key)->all();

            $tab = [
                'title' => $page['item']['label'] ?? 'صفحة',
                'url' => $tabUrl,
                'route' => $page['route'] ?? $request->route()->getName(),
            ];

            session(['zad_tabs' => array_slice(
                [$key => $tab] + $tabs,
                0,
                self::MAX_TABS,
                true
            )]);

        }

        return $response;
    }
}
