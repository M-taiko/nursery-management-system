<?php

namespace Database\Seeders\Bulk;

use App\Models\Branch;

/** One branch and everything attached to it that later seeders point at. */
final class SeededBranch
{
    /** @var array<string, int> stage slug => classroom id */
    public array $classrooms = [];

    /** @var array<int, SeededStaff> staff working from this branch */
    public array $staff = [];

    /** @var array<int, int> bus route id => its stop ids in order */
    public array $routeStops = [];

    /** @var array<int, SeededChild> */
    public array $children = [];

    /** @var array<int, SeededChild> */
    public array $busChildren = [];

    /** @var array<string> Y-m-d days the branch closed */
    public array $holidays = [];

    /** Whether payroll for the nursery-wide staff (admin, accountant) is booked under this branch. */
    public bool $hostsCentralStaff = false;

    public function __construct(public readonly Branch $branch) {}

    /** @return array<int, SeededStaff> */
    public function staffOf(string ...$roles): array
    {
        return array_values(array_filter($this->staff, fn (SeededStaff $staff) => in_array($staff->role, $roles, true)));
    }

    public function firstOf(string $role): SeededStaff
    {
        return $this->staffOf($role)[0];
    }

    public function id(): int
    {
        return $this->branch->id;
    }

    public function code(): string
    {
        return $this->branch->code;
    }
}
