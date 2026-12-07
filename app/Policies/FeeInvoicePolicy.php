<?php

namespace App\Policies;

use App\Models\FeeInvoice;
use App\Models\User;

class FeeInvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view invoices') || $user->can('view own invoices');
    }

    public function view(User $user, FeeInvoice $feeInvoice): bool
    {
        if ($user->can('view invoices') && $user->hasRole(['Admin', 'Manager', 'Accountant'])) {
            return true;
        }

        return $user->can('view own invoices')
            && $user->hasRole('Parent')
            && $feeInvoice->child?->parent_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('manage invoices');
    }

    public function update(User $user, FeeInvoice $feeInvoice): bool
    {
        return $user->can('manage invoices');
    }

    public function delete(User $user, FeeInvoice $feeInvoice): bool
    {
        return $user->hasRole('Admin');
    }
}
