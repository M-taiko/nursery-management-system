<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;

final class SeededStaff
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $role,
        public readonly string $salary,
        public readonly Carbon $hiredAt,
        public readonly bool $stillWorking,
    ) {}
}
