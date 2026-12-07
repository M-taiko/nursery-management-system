<?php

use App\Tenancy\TenantContext;

if (! function_exists('tenant')) {
    /** The tenant (nursery) the current request operates on, if any. */
    function tenant(): ?\App\Models\Tenant
    {
        return app(TenantContext::class)->tenant();
    }
}

if (! function_exists('route_exists')) {
    function route_exists(string $name): bool
    {
        return \Illuminate\Support\Facades\Route::has($name);
    }
}

if (! function_exists('zad_asset')) {
    /**
     * Frozen-kit asset URL carrying the file's mtime as a version: the host's
     * CDN caches static assets for a week, so a kit update would otherwise
     * not reach visitors until the cache expires.
     */
    function zad_asset(string $path): string
    {
        $file = public_path('assets/zad/' . $path);

        return asset('assets/zad/' . $path) . '?v=' . (is_file($file) ? filemtime($file) : 0);
    }
}

if (! function_exists('current_branch')) {
    function current_branch(): ?\App\Models\Branch
    {
        return app(TenantContext::class)->branch();
    }
}

if (! function_exists('label')) {
    /** Translate an enum-ish value ("pending", "bank_transfer"…) through the statuses catalogue. */
    function label(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $key = 'statuses.' . $value;

        $translated = __($key);

        return $translated === $key ? str_replace('_', ' ', $value) : $translated;
    }
}

if (! function_exists('money')) {
    /** Money as a decimal string with the tenant currency, never float math. */
    function money(float|int|string|null $amount, ?string $currency = null): string
    {
        $value = number_format((float) ($amount ?? 0), 2);

        $currency ??= tenant()?->currency ?? 'EGP';

        return $value . ' ' . $currency;
    }
}

if (! function_exists('compact_number')) {
    /** 1520 → "1.5K", for the dashboard KPI values. Pure PHP: no intl dependency on shared hosts. */
    function compact_number(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $sign = $value < 0 ? '-' : '';
        $abs = abs($value);

        if ($abs >= 1_000_000) {
            return $sign . rtrim(rtrim(number_format($abs / 1_000_000, 1), '0'), '.') . 'M';
        }

        if ($abs >= 1_000) {
            return $sign . rtrim(rtrim(number_format($abs / 1_000, 1), '0'), '.') . 'K';
        }

        return $sign . rtrim(rtrim(number_format($abs, 1), '0'), '.');
    }
}
