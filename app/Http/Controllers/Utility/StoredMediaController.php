<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Serves uploaded pictures at /storage — hosts that block symlinks have no public link. */
class StoredMediaController extends Controller
{
    private const EXTENSIONS = 'jpg|jpeg|png|gif|webp|svg|avif';

    private const MAX_AGE = 60 * 60 * 24 * 365;

    public function show(string $path): StreamedResponse
    {
        abort_unless(preg_match('~^[a-zA-Z0-9_/-]+\.(' . self::EXTENSIONS . ')$~', $path) === 1, 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        // Uploads carry random names and are never overwritten, so browsers may keep them for good.
        $headers = [
            'Cache-Control' => 'public, max-age=' . self::MAX_AGE . ', immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "script-src 'none'",
            'Content-Type' => $disk->mimeType($path),
        ];

        return $this->stream($disk, $path, $headers);
    }

    /** Pictures are sent in chunks so a large file never sits whole in memory. */
    private function stream(Filesystem $disk, string $path, array $headers): StreamedResponse
    {
        $length = $disk->size($path);

        return response()->stream(function () use ($disk, $path, $length): void {
            $stream = $disk->readStream($path);

            if ($stream === false) {
                return;
            }

            $remaining = $length;

            while ($remaining > 0 && ! feof($stream)) {
                $chunk = fread($stream, min(65536, $remaining));

                if ($chunk === false) {
                    break;
                }

                echo $chunk;
                $remaining -= strlen($chunk);
            }

            fclose($stream);
        }, 200, $headers + ['Content-Length' => $length]);
    }
}
