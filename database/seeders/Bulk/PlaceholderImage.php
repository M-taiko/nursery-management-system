<?php

namespace Database\Seeders\Bulk;

use Illuminate\Support\Facades\Storage;

/**
 * SVG stand-ins for the bulk data's pictures. Every file is written once and
 * shared by the rows that show the same thing, so thousands of rows do not
 * mean thousands of files on disk.
 */
final class PlaceholderImage
{
    private const DISK = 'public';

    public static function avatar(string $role): string
    {
        $colors = ['Admin' => '#1e3a8a', 'Manager' => '#0f766e', 'Teacher' => '#1e78c8', 'Supervisor' => '#7c3aed', 'Accountant' => '#b45309', 'Nurse' => '#be123c', 'Driver' => '#3f6212', 'Parent' => '#475569'];

        return self::put("avatars/bulk/{$role}.svg", mb_substr($role, 0, 2), $colors[$role] ?? '#334155');
    }

    public static function childPortrait(): string
    {
        return self::put('children/portraits/bulk.svg', 'طفل', '#b45309');
    }

    public static function activity(string $key, string $label): string
    {
        return self::put("children/photos/bulk/{$key}.svg", $label, '#0e7490');
    }

    public static function tenantLogo(string $key, string $name): string
    {
        return self::put("logos/bulk-{$key}.svg", $name, '#0f766e');
    }

    public static function receipt(): string
    {
        return self::put('expenses/attachments/bulk-receipt.svg', 'إيصال', '#475569');
    }

    private static function put(string $path, string $text, string $color): string
    {
        if (! Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->put($path, <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">
  <rect width="240" height="240" fill="{$color}"/>
  <circle cx="120" cy="96" r="54" fill="#ffffff" opacity="0.85"/>
  <text x="120" y="206" font-family="sans-serif" font-size="26" fill="#ffffff" text-anchor="middle">{$text}</text>
</svg>
SVG);
        }

        return $path;
    }
}
