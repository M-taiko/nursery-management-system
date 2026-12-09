<?php

namespace App\Http\Requests;

use App\Models\Classroom;
use App\Models\Subject;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class UpdateActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record activities');
    }

    public function rules(): array
    {
        return [
            'classroom_id' => ['required', new InNursery(Classroom::class)],
            'subject_id' => ['nullable', new InNursery(Subject::class)],
            'activity_date' => 'required|date',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'classroom_id.required' => 'يجب تحديد الفصل',
            'classroom_id.in_nursery' => 'الفصل غير موجود',
            'activity_date.required' => 'يجب تحديد تاريخ النشاط',
            'title.required' => 'يجب إدخال عنوان النشاط',
            'subject_id.in_nursery' => 'المادة غير موجودة',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['subject_id' => $this->subject_id === '' ? null : $this->subject_id]);
    }
}
