<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;

/**
 * Seeded randomness: the same seed always yields the same test data, so a
 * bug reported against the bulk data can be reproduced on any machine.
 */
final class Lottery
{
    public static function seed(int $seed): void
    {
        mt_srand($seed);
    }

    public static function int(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }

    public static function percent(int $chance): bool
    {
        return mt_rand(1, 100) <= $chance;
    }

    public static function pick(array $values): mixed
    {
        return $values[mt_rand(0, count($values) - 1)];
    }

    /** Whole pounds with a "real" piaster tail. */
    public static function money(int $min, int $max): string
    {
        return number_format(mt_rand($min * 100, $max * 100) / 100, 2, '.', '');
    }

    public static function phone(): string
    {
        return '01'.self::pick(['0', '1', '2', '5']).str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
    }

    public static function dayBetween(Carbon $from, Carbon $to): Carbon
    {
        return $from->copy()->addDays(mt_rand(0, max(0, $from->diffInDays($to))));
    }

    /** The weekdays from oldest to newest inside the window, weekends left out. */
    public static function weekdays(Carbon $from, Carbon $to): array
    {
        $days = [];

        for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
            if (! $date->isWeekend()) {
                $days[] = $date->copy();
            }
        }

        return $days;
    }

    /** A few weekdays a branch closed its doors, spread over the window. */
    public static function holidays(Carbon $from, Carbon $to, int $count): array
    {
        $days = self::weekdays($from, $to);

        return array_map(
            fn (int $key) => $days[$key]->toDateString(),
            (array) array_rand($days, $count),
        );
    }
}
