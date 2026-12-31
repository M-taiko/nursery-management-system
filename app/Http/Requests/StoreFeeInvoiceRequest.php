<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Models\FeePlan;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreFeeInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin || $this->user()->can('manage invoices');
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', new InNursery(Child::class)],
            'fee_plan_id' => ['nullable', new InNursery(FeePlan::class)],
            'amount' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0|lte:amount',
            'period' => 'nullable|date_format:Y-m',
            'due_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'discount.lte' => 'لا يمكن أن يزيد الخصم على المبلغ',
            'child_id.required' => 'يجب تحديد الطفل',
            'child_id.in_nursery' => 'الطفل المحدد غير موجود',
            'amount.required' => 'يجب إدخال المبلغ',
            'amount.min' => 'يجب أن يكون المبلغ صفر أو أكثر',
            'period.date_format' => 'اكتب الفترة بصيغة سنة-شهر، مثل 2026-12',
            'due_date.required' => 'يجب تحديد تاريخ الاستحقاق',
            'due_date.date' => 'تاريخ الاستحقاق غير صحيح',
        ];
    }
}
