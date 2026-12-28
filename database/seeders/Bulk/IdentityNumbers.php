<?php

namespace Database\Seeders\Bulk;

/** Identity numbers that must stay unique across every bulk row. */
final class IdentityNumbers
{
    /** An Egyptian-style 14 digit number; the series keeps subjects apart. */
    public static function nationalId(int $series, int $id): string
    {
        return '30301'.str_pad((string) $series, 2, '0', STR_PAD_LEFT).'01'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public static function pickupCode(int $childId): string
    {
        return 'PK'.strtoupper(str_pad(base_convert((string) $childId, 10, 36), 8, '0', STR_PAD_LEFT));
    }
}
