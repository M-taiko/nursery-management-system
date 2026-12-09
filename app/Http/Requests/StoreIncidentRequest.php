<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record incidents');
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', new InNursery(Child::class)],
            'incident_date' => 'required|date',
            'type' => 'required|in:injury,illness,accident',
            'severity' => 'required|in:minor,moderate,severe',
            'location' => 'nullable|string|max:255',
            'description' => 'required|string|max:2000',
            'action_taken' => 'nullable|string|max:2000',
            'parent_notified' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required' => 'يجب تحديد الطفل',
            'child_id.in_nursery' => 'الطفل غير موجود',
            'incident_date.required' => 'يجب تحديد تاريخ الحادث',
            'type.required' => 'يجب تحديد نوع الحادث',
            'type.in' => 'نوع الحادث غير صحيح',
            'severity.required' => 'يجب تحديد درجة الخطورة',
            'severity.in' => 'درجة الخطورة غير صحيحة',
            'description.required' => 'يجب إدخال وصف الحادث',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['parent_notified' => $this->boolean('parent_notified')]);
    }
}
