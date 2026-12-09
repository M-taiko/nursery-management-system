<?php

namespace App\Http\Requests;

use App\Models\Stage;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreFeePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage plans');
    }

    public function rules(): array
    {
        $planId = $this->route('fee_plan')?->id ?? $this->route('feePlan')?->id;

        return [
            'name' => 'required|string|max:255',
            'stage_id' => ['nullable', new InNursery(Stage::class)],
            'amount' => 'required|numeric|min:0',
            'frequency' => 'required|in:monthly,weekly,daily,quarterly,semi_annual,annual',
            'attendance_type' => 'required|in:full_day,half_day',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', true),
            'stage_id' => $this->input('stage_id') ?: null,
        ]);
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم الباقة مطلوب',
            'amount.required' => 'المبلغ مطلوب',
            'amount.min' => 'المبلغ يجب أن يكون صفراً أو أكثر',
            'frequency.required' => 'دورية الاشتراك مطلوبة',
            'attendance_type.required' => 'نوع اليوم مطلوب',
        ];
    }
}
