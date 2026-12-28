<?php

namespace App\Support;

/** A money amount spelled out in Arabic for receipts, vouchers and invoices: "فقط ألف وخمسمائة جنيه مصري لا غير". */
final class AmountInWords
{
    private const ONES = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة',
        'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];

    private const TENS = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];

    private const HUNDREDS = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];

    /** unit name, its dual, its plural for 3–10. */
    private const SCALES = [1 => ['ألف', 'آلاف'], 2 => ['مليون', 'ملايين'], 3 => ['مليار', 'مليارات']];

    private const CURRENCIES = [
        'EGP' => 'جنيه مصري',
        'SAR' => 'ريال سعودي',
        'AED' => 'درهم إماراتي',
        'KWD' => 'دينار كويتي',
        'QAR' => 'ريال قطري',
        'OMR' => 'ريال عماني',
        'BHD' => 'دينار بحريني',
        'JOD' => 'دينار أردني',
        'USD' => 'دولار أمريكي',
        'EUR' => 'يورو',
    ];

    /** The whole amount and its two decimals, read from a decimal string without floating-point math. */
    public static function money(string|float|int|null $amount, string $currency): string
    {
        [$whole, $fraction] = self::split($amount);
        $unit = self::CURRENCIES[$currency] ?? $currency;

        $text = 'فقط '.self::number($whole).' '.$unit;

        if ($fraction > 0) {
            $text .= ' و'.self::number($fraction).($fraction > 2 && $fraction < 11 ? ' قروش' : ' قرش');
        }

        return $text.' لا غير';
    }

    /** @return array{0: int, 1: int} */
    private static function split(string|float|int|null $amount): array
    {
        $digits = preg_replace('/[^0-9.]/', '', (string) ($amount ?? '0')) ?? '0';
        [$whole, $fraction] = [...explode('.', $digits, 2), ''];

        return [(int) $whole, (int) str_pad(substr($fraction, 0, 2), 2, '0')];
    }

    private static function number(int $value): string
    {
        if ($value === 0) {
            return 'صفر';
        }

        $parts = [];
        $scale = 0;

        while ($value > 0) {
            [$value, $chunk] = [intdiv($value, 1000), $value % 1000];

            // One of a larger unit reads as the unit alone: "مليون", never "واحد مليون".
            if ($chunk === 1 && $scale > 0) {
                array_unshift($parts, self::scale(1, $scale));
            } elseif ($chunk > 0) {
                array_unshift($parts, trim(self::group($chunk).' '.self::scale($chunk, $scale)));
            }

            $scale++;
        }

        return implode(' و', $parts);
    }

    private static function group(int $value): string
    {
        $parts = [];
        $remainder = $value % 100;

        if (intdiv($value, 100) > 0) {
            $parts[] = self::HUNDREDS[intdiv($value, 100)];
        }

        if ($remainder >= 20) {
            $ones = self::ONES[$remainder % 10];
            $tens = self::TENS[intdiv($remainder, 10)];

            $parts[] = $ones === '' ? $tens : "{$ones} و{$tens}";
        } elseif ($remainder > 0) {
            $parts[] = self::ONES[$remainder];
        }

        return implode(' و', $parts);
    }

    /** "ألف", "ألفان", "آلاف" (3–10), "ألفاً" (11 and up); nothing for the ones group. */
    private static function scale(int $count, int $scale): string
    {
        if ($scale === 0) {
            return '';
        }

        [$unit, $plural] = self::SCALES[$scale];

        return match (true) {
            $count === 1 => $unit,
            $count === 2 => $unit.'ان',
            $count <= 10 => $plural,
            default => $unit.'اً',
        };
    }
}
