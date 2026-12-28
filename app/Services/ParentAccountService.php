<?php

namespace App\Services;

use App\Models\User;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Illuminate\Support\Str;

/** Guardian (parent) accounts: created with the Parent role in the nursery, and nothing else. */
class ParentAccountService
{
    public function __construct(private NurseryMembership $membership, private TenantContext $context) {}

    /**
     * A guardian signs in with the phone number, so the address is optional;
     * the password is typed by the admin or generated and handed back once.
     *
     * @param  array{name?: ?string, phone?: ?string, email?: ?string, password?: ?string}  $attributes
     */
    public function createGuardian(array $attributes): GuardianAccount
    {
        $typed = filled($attributes['password'] ?? null) ? $attributes['password'] : null;
        $password = $typed ?? Str::password(length: 12);

        $guardian = User::create([
            'name' => $attributes['name'],
            'phone' => $attributes['phone'] ?? null,
            'email' => filled($attributes['email'] ?? null) ? mb_strtolower(trim($attributes['email'])) : null,
            'password' => $password,
            'is_active' => $attributes['is_active'] ?? true,
            // No address to verify: the account is ready the moment the admin hands out its password.
            'email_verified_at' => now(),
        ]);

        $this->membership->assign($guardian, (int) $this->context->tenantId(), 'Parent');

        return new GuardianAccount($guardian, $password, $typed === null);
    }

    /** A fresh password for a guardian who forgot theirs; the plain value is shown to the admin once. */
    public function resetPassword(User $guardian): string
    {
        $password = Str::password(length: 12);

        $guardian->update(['password' => $password]);

        return $password;
    }
}
