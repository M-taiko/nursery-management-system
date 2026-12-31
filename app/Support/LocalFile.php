<?php

namespace App\Support;

/** Local files handed to the PDF. It loads images from a data URI rather than a file path: no chroot, drive letter or symlink to trip over. */
final class LocalFile
{
    private const IMAGE_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    /** The image as a data URI, or an empty string for a file the PDF would not draw. */
    public static function imageDataUrl(string $path): string
    {
        $mime = self::IMAGE_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        if ($mime === null || ! is_file($path)) {
            return '';
        }

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}
