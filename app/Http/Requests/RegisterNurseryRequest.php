<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterNurseryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nursery_name' => ['required', 'string', 'max:255'],
            'branch_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'nursery_name.required' => 'يجب إدخال اسم الروضة',
            'branch_name.required' => 'يجب إدخال اسم المقر',
            'name.required' => 'يجب إدخال اسمك',
            'email.required' => 'يجب إدخال البريد الإلكتروني',
            'email.unique' => 'هذا البريد مستخدم بالفعل',
            'password.required' => 'يجب إدخال كلمة المرور',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق',
        ];
    }
}
