<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class StoredImageController extends Controller
{
    private const EXTENSIONS = 'jpg|jpeg|png|gif|webp|svg|avif';

    private const MAX_AGE = 60 * 60 * 24 * 365;

    public function show(string $path): Response
    {
        abort_unless(preg_match('~^[a-zA-Z0-9_/-]+\.(' . self::EXTENSIONS . ')$~', $path) === 1, 404);

        abort_unless(Storage::disk('public')->exists($path), 404);

        // Uploads carry random names and are never overwritten, so browsers may keep them for good.
        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=' . self::MAX_AGE . ', immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "script-src 'none'",
        ]);
    }
}
