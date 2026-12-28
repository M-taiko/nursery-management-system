<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\UniquePhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage children');
    }

    public function rules(): array
    {
        $guardian = $this->route('parent');

        return [
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:30', new UniquePhone($guardian?->id)],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($guardian?->id)],
            'is_active' => 'boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => filled($this->input('email')) ? $this->input('email') : null]);
    }
}
