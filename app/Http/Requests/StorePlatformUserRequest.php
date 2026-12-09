<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;

/** The platform owner adds an account: new, or a free one the email already names. */
class StorePlatformUserRequest extends PlatformUserRequest
{
    public function rules(): array
    {
        return $this->accountRules() + [
            'password' => ['required_without:existing_user_id', 'nullable', 'confirmed', Password::defaults()],
        ];
    }

    protected function userId(): ?int
    {
        return null;
    }

    protected function mayNameAnotherAccount(): bool
    {
        return true;
    }
}
