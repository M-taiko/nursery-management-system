<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage expenses');
    }

    public function rules(): array
    {
        return [
            'category' => 'required|in:rent,utilities,salaries,supplies,maintenance,marketing,transport,other',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'paid_to' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,bank_transfer,card,online',
            'reference' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'يجب تحديد بند المصروف',
            'amount.required' => 'المبلغ مطلوب',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر',
            'expense_date.required' => 'تاريخ المصروف مطلوب',
            'payment_method.required' => 'طريقة الدفع مطلوبة',
        ];
    }
}
