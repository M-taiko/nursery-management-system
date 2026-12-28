<?php

namespace App\Http\Requests;

use App\Rules\UniquePhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreParentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage children');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:30', new UniquePhone],
            'email' => 'nullable|string|lowercase|email|max:255|unique:users,email',
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
            'is_active' => 'boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => filled($this->input('email')) ? $this->input('email') : null]);
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم ولي الأمر مطلوب',
            'phone.required' => 'رقم هاتف ولي الأمر مطلوب — يُستخدم لتسجيل الدخول',
            'email.email' => 'البريد الإلكتروني غير صحيح',
            'email.unique' => 'هذا البريد مستخدم بالفعل',
            'password.min' => 'كلمة المرور 8 أحرف على الأقل',
        ];
    }
}
