<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Models\Subject;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreDailyEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin || $this->user()->can('record evaluations');
    }

    public function rules(): array
    {
        $levels = 'in:excellent,very_good,good,average,needs_improvement';

        return [
            // The edit form never re-sends the child; the controller keeps the stored one.
            'child_id'                => [($this->isMethod('PUT') ? 'nullable' : 'required'), new InNursery(Child::class)],
            'subject_id'              => ['required', new InNursery(Subject::class)],
            'evaluation_date'         => 'required|date',
            'understanding_level'     => "required|$levels",
            'comprehension_percentage'=> 'nullable|integer|min:0|max:100',
            'curriculum_progress'     => 'nullable|string|max:500',
            'homework'                => 'nullable|string|max:255',
            'class_performance'       => "nullable|$levels",
            // NOT NULL in the schema: a missing value must be a validation error, not a 500.
            'behavior'                => "required|$levels",
            'teacher_notes'           => 'nullable|string|max:1000',
            'is_absent'               => 'boolean',
            'absence_reason'          => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required'            => 'يجب تحديد الطفل',
            'child_id.in_nursery'              => 'الطفل المحدد غير موجود',
            'subject_id.required'          => 'يجب تحديد المادة',
            'behavior.required'            => 'يجب تحديد السلوك',
            'subject_id.in_nursery'            => 'المادة المحددة غير موجودة',
            'evaluation_date.required'     => 'يجب تحديد تاريخ التقييم',
            'understanding_level.required' => 'يجب تحديد مستوى الفهم',
            'understanding_level.in'       => 'مستوى الفهم غير صحيح',
            'comprehension_percentage.min' => 'النسبة يجب أن تكون بين 0 و 100',
            'comprehension_percentage.max' => 'النسبة يجب أن تكون بين 0 و 100',
        ];
    }
}
