<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/** A gallery upload: a picture up to 5MB, or a video up to 50MB. */
class PictureOrVideo implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $mime = $value->getMimeType();
        $megabytes = $value->getSize() / 1024 / 1024;

        if (str_starts_with($mime, 'video/')) {
            if (! in_array($mime, ['video/mp4', 'video/webm'], true)) {
                $fail('صيغة الفيديو يجب أن تكون MP4 أو WebM');
            } elseif ($megabytes > 50) {
                $fail('حجم الفيديو يجب ألا يتجاوز 50 ميجابايت');
            }

            return;
        }

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $fail('صيغة الصورة يجب أن تكون: jpeg, png, webp — أو فيديو MP4 / WebM');
        } elseif ($megabytes > 5) {
            $fail('حجم الصورة يجب ألا يتجاوز 5 ميجابايت');
        }
    }
}
