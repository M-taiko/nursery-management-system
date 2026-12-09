<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Models\FeeItem;
use App\Models\FeePlan;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage subscriptions');
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', new InNursery(Child::class)],
            'fee_plan_id' => ['required', new InNursery(FeePlan::class)],
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,paused,expired,cancelled',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'discount_reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
            'fee_items' => 'nullable|array',
            'fee_items.*' => [new InNursery(FeeItem::class)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'end_date' => $this->input('end_date') ?: null,
            'discount_percent' => $this->input('discount_percent') ?: 0,
            'fee_items' => $this->input('fee_items') ?: [],
        ]);
    }

    public function messages(): array
    {
        return [
            'child_id.required' => 'يجب تحديد الطفل',
            'fee_plan_id.required' => 'يجب تحديد الباقة',
            'start_date.required' => 'تاريخ بداية الاشتراك مطلوب',
            'end_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية',
            'status.required' => 'حالة الاشتراك مطلوبة',
        ];
    }
}
