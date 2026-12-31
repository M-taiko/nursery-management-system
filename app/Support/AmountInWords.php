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

    /** The small coin, its plural for 3–10, and how many of it make a hundredth of the currency (a dinar is a thousand fils). */
    private const SUBUNITS = [
        'EGP' => ['قرش', 'قروش', 1],
        'SAR' => ['هللة', 'هللات', 1],
        'AED' => ['فلس', 'فلوس', 1],
        'QAR' => ['درهم', 'دراهم', 1],
        'KWD' => ['فلس', 'فلوس', 10],
        'BHD' => ['فلس', 'فلوس', 10],
        'JOD' => ['فلس', 'فلوس', 10],
        'OMR' => ['بيسة', 'بيسات', 10],
        'USD' => ['سنت', 'سنتات', 1],
        'EUR' => ['سنت', 'سنتات', 1],
    ];

    /** The whole amount and its two decimals, read from a decimal string without floating-point math. */
    public static function money(string|float|int|null $amount, string $currency): string
    {
        [$whole, $fraction] = self::split($amount);
        $unit = self::CURRENCIES[$currency] ?? $currency;

        $text = 'فقط '.self::number($whole).' '.$unit;

        if ($fraction > 0) {
            [$one, $many, $perHundredth] = self::SUBUNITS[$currency] ?? self::SUBUNITS['EGP'];
            $count = $fraction * $perHundredth;
            $text .= ' و'.self::number($count).' '.($count % 100 > 2 && $count % 100 < 11 ? $many : $one);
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

            // One or two of a larger unit read as the unit alone: "مليون", "ألفان", never "اثنان ألفان".
            if ($chunk <= 2 && $chunk > 0 && $scale > 0) {
                array_unshift($parts, self::scale($chunk, $scale));
            } elseif ($chunk > 0) {
                // "مائتان" loses its nun before the thing it counts: "مائتا ألف".
                $words = $scale > 0 && $chunk === 200 ? 'مائتا' : self::group($chunk);
                array_unshift($parts, trim($words.' '.self::scale($chunk, $scale)));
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

    /** "ألف", "ألفان", "آلاف" (3–10), "ألفاً" (11–99), decided by the last two digits; "ألف" after a round hundred. */
    private static function scale(int $count, int $scale): string
    {
        if ($scale === 0) {
            return '';
        }

        [$unit, $plural] = self::SCALES[$scale];

        $last = $count % 100;

        return match (true) {
            $count === 2 => $unit.'ان',
            $last <= 2 => $unit,
            $last <= 10 => $plural,
            default => $unit.'اً',
        };
    }
}
