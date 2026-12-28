<?php

namespace Database\Seeders\Bulk;

use App\Models\Tenant;

/** What the bulk seeders have built for one nursery so far, in the order they build it. */
final class NurserySeed
{
    /** @var array<string, array{id: int, name: string, monthly_fee: string, age_from: int, age_to: int}> keyed by stage slug */
    public array $stages = [];

    /** @var array<string, array{id: int, name: string}> keyed by subject slug */
    public array $subjects = [];

    /** @var array<int, array{id: int, name: string, area: string}> */
    public array $skills = [];

    /** @var array<string, array{id: int, name: string, amount: string}> keyed by plan slug */
    public array $plans = [];

    /** @var array<string, array{id: int, name: string, amount: string, kind: string}> keyed by item slug */
    public array $feeItems = [];

    /** @var array<string, int> role name => role id */
    public array $roles = [];

    public int $adminId = 0;

    public int $accountantId = 0;

    /** @var array<int, SeededBranch> */
    public array $branches = [];

    public function __construct(public readonly Tenant $tenant, public readonly string $passwordHash) {}

    /** Short code used in emails and slugs: "n03" for the third bulk nursery. */
    public function code(): string
    {
        return 'n'.substr($this->tenant->slug, -2);
    }

    /** @return array<int, int> */
    public function subjectIds(): array
    {
        return array_map(fn (array $subject) => $subject['id'], $this->subjects);
    }
}
