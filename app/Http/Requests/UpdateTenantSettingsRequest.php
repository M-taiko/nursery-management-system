<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage settings');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'locale' => ['required', Rule::in(['ar', 'en'])],
            'currency' => 'required|string|size:3',
            'sibling_discount_percent' => 'nullable|numeric|min:0|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'يجب إدخال اسم الروضة',
            'locale.in' => 'اللغة غير صحيحة',
            'currency.required' => 'يجب إدخال رمز العملة',
            'currency.size' => 'رمز العملة يجب أن يكون 3 أحرف (مثل EGP)',
            'sibling_discount_percent.min' => 'نسبة الخصم لا يمكن أن تكون سالبة',
            'sibling_discount_percent.max' => 'نسبة الخصم لا يمكن أن تتجاوز 100',
            'logo.image' => 'الشعار يجب أن يكون صورة',
            'logo.max' => 'حجم الشعار لا يمكن أن يتجاوز 2 ميجابايت',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['sibling_discount_percent' => $this->sibling_discount_percent === '' ? null : $this->sibling_discount_percent]);
    }
}
