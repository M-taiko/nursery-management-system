<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Models\User;

/** Hands a nursery to one of its members: the nursery's email becomes theirs and they hold the Admin role. */
class AssignNurseryManager
{
    public function __construct(private NurseryMembership $membership) {}

    public function __invoke(Tenant $tenant, User $member): void
    {
        $tenant->update(['email' => $member->email]);

        $this->membership->assign($member, $tenant->getKey(), 'Admin');
    }
}
