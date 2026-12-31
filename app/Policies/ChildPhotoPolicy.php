<?php

namespace App\Policies;

use App\Models\ChildPhoto;
use App\Models\User;

class ChildPhotoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view child photos');
    }

    public function view(User $user, ChildPhoto $childPhoto): bool
    {
        if ($user->hasRole(['Admin', 'Manager', 'Teacher', 'Supervisor'])) {
            return true;
        }

        return $user->hasRole('Parent')
            && $user->can('view own children photos')
            && $childPhoto->child?->parent_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('upload child photos');
    }

    public function delete(User $user, ChildPhoto $childPhoto): bool
    {
        if ($user->can('manage child photos')) {
            return true;
        }

        return $user->can('delete child photos')
            && ($user->hasRole('Admin') || $childPhoto->uploaded_by === $user->id);
    }
}
