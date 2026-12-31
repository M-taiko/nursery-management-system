<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** One phone number, one account: numbers are compared by digits, however each was typed. */
class UniquePhone implements ValidationRule
{
    public function __construct(private ?int $exceptUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $holders = User::withoutGlobalScopes(['tenant', 'branch'])->withPhone((string) $value)->pluck('id');

        // An account keeps the number it already has, even one that an older record shares.
        $taken = $holders->isNotEmpty() && ! $holders->contains($this->exceptUserId);

        if ($taken) {
            $fail('هذا الرقم مسجل لحساب آخر');
        }
    }
}
