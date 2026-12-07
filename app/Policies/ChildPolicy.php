<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\User;

class ChildPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view children');
    }

    public function view(User $user, Child $child): bool
    {
        if ($user->hasRole(['Admin', 'Manager', 'Accountant', 'Supervisor', 'Nurse', 'Driver', 'Teacher'])) {
            return true;
        }

        return $user->hasRole('Parent') && $child->parent_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('manage children');
    }

    public function update(User $user, Child $child): bool
    {
        return $user->can('manage children');
    }

    public function delete(User $user, Child $child): bool
    {
        return $user->hasRole('Admin');
    }
}
