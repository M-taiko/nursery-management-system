<?php

use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        // Outside the web group: the browser fetches it on its own, with no session to open or nursery to choose.
        then: fn () => \Illuminate\Support\Facades\Route::get('/sw.js', fn () => \App\Support\ServiceWorker::response()),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Route models must resolve only once the tenant context is set, otherwise
        // the tenant scope is missing from the binding query and any id in the URL
        // resolves, across nurseries.
        $middleware->web(remove: [
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\FlatQuery::class,
            SetTenantContext::class,
            SetLocale::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'super-admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'route-permission' => \App\Http\Middleware\RequireRoutePermission::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
