<?php

namespace App\Services;

use App\Models\User;

/** A guardian account as just created, with its password in plain text for the admin to hand out. */
readonly class GuardianAccount
{
    public function __construct(
        public User $user,
        public string $password,
        public bool $passwordWasGenerated,
    ) {}
}
