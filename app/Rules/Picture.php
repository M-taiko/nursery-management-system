<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/** A gallery upload: a picture up to 5MB. Never a video. */
class Picture implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $megabytes = $value->getSize() / 1024 / 1024;

        if (! in_array($value->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $fail('يجب أن تكون الصورة بصيغة jpeg أو png أو webp');
        } elseif ($megabytes > 5) {
            $fail('حجم الصورة يجب ألا يتجاوز 5 ميجابايت');
        }
    }
}
