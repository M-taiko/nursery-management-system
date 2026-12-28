<?php

namespace App\Rules;

use App\Models\User;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** One phone number, one account: numbers are compared by digits, however each was typed. */
class UniquePhone implements ValidationRule
{
    public function __construct(private ?int $exceptUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = User::withoutGlobalScopes(['tenant', 'branch'])
            ->where('id', '!=', $this->exceptUserId ?? 0)
            ->where('phone', 'like', '%'.substr(PhoneNumber::digits((string) $value), -10))
            ->exists(fn (User $user) => PhoneNumber::matches($user->phone, (string) $value));

        if ($taken) {
            $fail('هذا الرقم مسجل لحساب آخر');
        }
    }
}
