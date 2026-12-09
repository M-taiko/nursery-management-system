<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\ImageInterface;

/** Stores uploaded pictures scaled and re-encoded: a phone photo becomes a few hundred kilobytes. */
class CompressedImage
{
    private const QUALITY = 82;

    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    public function __construct(private ImageManager $images = new ImageManager(new Driver())) {}

    /** SVG stays as it is — it is already small and is not a bitmap. Returns the stored path. */
    public function store(UploadedFile $file, string $directory, int $maxDimension = 2000): string
    {
        if (str_starts_with($file->getMimeType(), 'image/svg')) {
            return $file->store($directory, 'public');
        }

        $image = $this->images->read($file->getRealPath());

        if ($image->width() > $maxDimension || $image->height() > $maxDimension) {
            $image->scaleDown(width: $maxDimension, height: $maxDimension);
        }

        // PNG and GIF keep their format: printed cards (QR, invoices) cannot show WebP.
        $encoded = match ($file->getMimeType()) {
            'image/jpeg' => $image->toJpeg(quality: self::QUALITY),
            'image/webp' => $image->toWebp(quality: self::QUALITY),
            'image/png' => $image->toPng(),
            default => $image->toGif(),
        };

        return $this->write($encoded, $directory, $file->getMimeType());
    }

    /** A square thumbnail of an already stored picture, in its own directory. Returns the stored path. */
    public function thumbnail(string $path, int $size, string $directory): string
    {
        $image = $this->images->read(Storage::disk('public')->path($path))->cover($size, $size);

        return $this->write($image->toJpeg(quality: self::QUALITY), $directory, 'image/jpeg');
    }

    private function write(EncodedImageInterface $encoded, string $directory, string $mime): string
    {
        $path = $directory . '/' . Str::random(40) . '.' . (self::EXTENSIONS[$mime] ?? 'jpg');

        Storage::disk('public')->put($path, (string) $encoded);

        return $path;
    }
}
