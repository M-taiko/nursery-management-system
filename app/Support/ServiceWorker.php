<?php

namespace App\Support;

use Illuminate\Http\Response;

/**
 * The script that lets the app be installed and open without a connection. It is a route, not
 * a file: its version is taken from the files it keeps, so every release replaces them by itself,
 * and the host's week-long cache of static files never holds an old one back.
 */
final class ServiceWorker
{
    public static function response(): Response
    {
        return response(view('pwa.service-worker', ['version' => self::version()])->render(), 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    private static function version(): string
    {
        $files = [public_path('build/manifest.json'), public_path('offline.html'), ...glob(public_path('assets/zad/*/*')), ...glob(public_path('images/brand/*'))];

        return substr(md5(implode('|', array_map(fn (string $file) => basename($file).':'.(is_file($file) ? md5_file($file) : ''), $files))), 0, 12);
    }
}
