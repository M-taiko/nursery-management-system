<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StorePenaltyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('view staff');
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', new InNursery(User::class)],
            'penalty_date' => 'required|date',
            'reason' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'يجب تحديد الموظف',
            'user_id.in_nursery' => 'الموظف غير موجود',
            'penalty_date.required' => 'يجب تحديد تاريخ الخصم',
            'reason.required' => 'يجب إدخال سبب الخصم',
            'amount.required' => 'يجب إدخال مبلغ الخصم',
            'amount.min' => 'يجب أن يكون المبلغ أكبر من صفر',
        ];
    }
}
