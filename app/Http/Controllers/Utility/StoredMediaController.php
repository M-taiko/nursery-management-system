<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Serves uploaded pictures and videos at /storage — hosts that block symlinks have no public link. */
class StoredMediaController extends Controller
{
    private const EXTENSIONS = 'jpg|jpeg|png|gif|webp|svg|avif|mp4|webm';

    private const CHUNK = 65536;

    private const MAX_AGE = 60 * 60 * 24 * 365;

    public function show(Request $request, string $path): StreamedResponse
    {
        abort_unless(preg_match('~^[a-zA-Z0-9_/-]+\.(' . self::EXTENSIONS . ')$~', $path) === 1, 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        // Uploads carry random names and are never overwritten, so browsers may keep them for good.
        $headers = [
            'Cache-Control' => 'public, max-age=' . self::MAX_AGE . ', immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $disk->mimeType($path),
        ];

        if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'webm'], true)) {
            $headers['Content-Security-Policy'] = "script-src 'none'";

            return $disk->response($path, null, $headers);
        }

        return $this->stream($request, $disk, $path, $headers);
    }

    /**
     * A player asks for the file in ranges so it can start quickly and jump around.
     * PHP's output buffering would otherwise hold the whole video in memory.
     */
    private function stream(Request $request, Filesystem $disk, string $path, array $headers): StreamedResponse
    {
        $size = $disk->size($path);
        $start = 0;
        $end = $size - 1;
        $status = 200;

        if (preg_match('/bytes=(\d*)-(\d*)/', (string) $request->header('Range'), $range)) {
            // "bytes=-500" means the last 500 bytes; "bytes=1000-" means everything from byte 1000 on.
            $start = $range[1] === '' ? max(0, $size - (int) $range[2]) : (int) $range[1];
            $end = ($range[1] !== '' && $range[2] !== '') ? min((int) $range[2], $size - 1) : $size - 1;

            if ($start > $end) {
                return response()->stream(function (): void {}, 416, ['Content-Range' => "bytes */{$size}"]);
            }

            $status = 206;
        }

        $length = $end - $start + 1;

        return response()->stream(function () use ($disk, $path, $start, $length): void {
            $stream = $disk->readStream($path);

            if ($stream === false) {
                return;
            }

            fseek($stream, $start);

            $remaining = $length;

            while ($remaining > 0 && ! feof($stream)) {
                $chunk = fread($stream, min(self::CHUNK, $remaining));

                if ($chunk === false) {
                    break;
                }

                echo $chunk;
                $remaining -= strlen($chunk);
            }

            fclose($stream);
        }, $status, $headers + [
            'Accept-Ranges' => 'bytes',
            'Content-Length' => $length,
        ] + ($status === 206 ? ['Content-Range' => "bytes {$start}-{$end}/{$size}"] : []));
    }
}
