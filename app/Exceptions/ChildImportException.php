<?php

namespace App\Exceptions;

/** A children import sheet that cannot be read as one: wrong file, missing headers, too long. */
final class ChildImportException extends \RuntimeException
{
    public static function unreadable(): self
    {
        return new self('تعذّر قراءة الملف. حمّل القالب من جديد واملأه ثم ارفعه بصيغة Excel (.xlsx)');
    }

    /** @param array<int, string> $headers */
    public static function missingHeaders(array $headers): self
    {
        return new self('أعمدة مطلوبة غير موجودة في الصف الأول: ' . implode('، ', $headers));
    }

    public static function empty(): self
    {
        return new self('الملف لا يحتوي على أي صف بيانات. املأ الصفوف تحت العناوين ثم ارفعه');
    }

    public static function tooLong(int $max): self
    {
        return new self("الملف يحتوي على أكثر من {$max} صف. قسّم الأطفال على أكثر من ملف");
    }
}
