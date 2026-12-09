<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** The platform owner sets a new password for one member of a nursery. */
class UpdateNurseryUserPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_super_admin;
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'يجب إدخال كلمة المرور الجديدة',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق',
        ];
    }
}
