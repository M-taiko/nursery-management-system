<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreMedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage medications');
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', new InNursery(Child::class)],
            'name' => 'required|string|max:255',
            'dose' => 'required|string|max:100',
            'times' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
            'instructions' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required' => 'يجب تحديد الطفل',
            'child_id.in_nursery' => 'الطفل غير موجود',
            'name.required' => 'يجب إدخال اسم الدواء',
            'dose.required' => 'يجب إدخال الجرعة',
            'times.required' => 'يجب إدخال مواعيد الإعطاء',
            'start_date.required' => 'يجب تحديد تاريخ البداية',
            'end_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'end_date' => $this->end_date === '' ? null : $this->end_date,
        ]);
    }
}
