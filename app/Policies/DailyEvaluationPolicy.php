<?php

namespace App\Policies;

use App\Models\DailyEvaluation;
use App\Models\User;

class DailyEvaluationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view evaluations');
    }

    public function view(User $user, DailyEvaluation $dailyEvaluation): bool
    {
        if ($user->hasRole(['Admin', 'Manager', 'Accountant'])) {
            return true;
        }

        if ($dailyEvaluation->teacher_id === $user->id) {
            return true;
        }

        return $user->hasRole('Parent') && $dailyEvaluation->child?->parent_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('record evaluations');
    }

    public function update(User $user, DailyEvaluation $dailyEvaluation): bool
    {
        return $user->hasRole('Admin') || $dailyEvaluation->teacher_id === $user->id;
    }

    public function delete(User $user, DailyEvaluation $dailyEvaluation): bool
    {
        return $user->hasRole('Admin');
    }
}
