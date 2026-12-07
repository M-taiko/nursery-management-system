<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaySalaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage payroll');
    }

    public function rules(): array
    {
        return [
            'paid_on' => 'required|date',
            'payment_method' => 'required|in:cash,bank_transfer',
            'notes' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'paid_on.required' => 'يجب تحديد تاريخ الصرف',
            'paid_on.date' => 'تاريخ الصرف غير صحيح',
            'payment_method.required' => 'يجب تحديد طريقة الصرف',
            'payment_method.in' => 'طريقة الصرف غير صحيحة',
        ];
    }
}
