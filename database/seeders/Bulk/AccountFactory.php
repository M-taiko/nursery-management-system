<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;

/** A fully populated `users` row; callers override what makes the account what it is. */
final class AccountFactory
{
    private const REMEMBER_TOKEN_LENGTH = 10;

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function make(int $id, string $passwordHash, array $attributes): array
    {
        $joined = $attributes['created_at'] ?? Carbon::now();

        return [
            'id' => $id,
            'name' => '—',
            'email' => "account-{$id}@bulk.test",
            'phone' => Lottery::phone(),
            'avatar' => null,
            'email_verified_at' => $joined->copy()->addHours(2),
            'password' => $passwordHash,
            'is_active' => true,
            'remember_token' => null,
            'tenant_id' => null,
            'branch_id' => null,
            'is_super_admin' => false,
            'job_title' => null,
            'hire_date' => null,
            'base_salary' => null,
            'national_id' => null,
            ...$attributes,
            'created_at' => $joined,
            'updated_at' => $joined->copy()->addDays(Lottery::int(0, 20)),
        ];
    }
}
