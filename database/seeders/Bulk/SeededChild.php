<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;

final class SeededChild
{
    public int $busRouteId = 0;

    public int $busStopId = 0;

    /** The parent's name as written on their account. */
    public string $parentName = '';

    /** The parent's own pickup row, then the grandmother's. */
    public array $pickupIds = [];

    public function __construct(
        public readonly int $id,
        public readonly int $parentId,
        public readonly string $name,
        public readonly string $stageSlug,
        public readonly string $status,
        public readonly Carbon $enrolledAt,
        public readonly bool $hasPhotoConsent,
        public readonly bool $wantsBus,
        public readonly array $addOns,
    ) {}

    public function usesBus(): bool
    {
        return $this->busRouteId !== 0;
    }
}
