<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;

/** The platform owner changes an account: its name, email, nursery, role, state, and password when given. */
class UpdatePlatformUserRequest extends PlatformUserRequest
{
    public function rules(): array
    {
        return $this->accountRules() + [
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    protected function userId(): ?int
    {
        return $this->route('user') !== null ? (int) $this->route('user') : null;
    }

    protected function mayNameAnotherAccount(): bool
    {
        return false;
    }
}
