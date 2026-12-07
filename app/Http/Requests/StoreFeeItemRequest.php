<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeeItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage plans');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'kind' => 'required|in:registration,activity,bus,meal,other',
            'frequency' => 'required|in:one_time,monthly,weekly,daily',
            'amount' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'description' => 'nullable|string|max:500',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active', true)]);
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم الخدمة مطلوب',
            'kind.required' => 'نوع الخدمة مطلوب',
            'frequency.required' => 'دورية التحصيل مطلوبة',
            'amount.required' => 'المبلغ مطلوب',
        ];
    }
}
