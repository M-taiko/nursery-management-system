<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreBehaviorRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin || $this->user()->can('record behavior');
    }

    public function rules(): array
    {
        return [
            // The edit form never re-sends the child; the controller keeps the stored one.
            'child_id'      => [($this->isMethod('PUT') ? 'nullable' : 'required'), new InNursery(Child::class)],
            'record_date'   => 'required|date',
            'type'          => 'required|in:positive,negative,neutral',
            'category'      => 'nullable|string|max:100',
            'description'   => 'required|string|max:1000',
            'action_taken'  => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required'    => 'يجب تحديد الطفل',
            'child_id.in_nursery'      => 'الطفل المحدد غير موجود',
            'record_date.required' => 'يجب تحديد تاريخ السجل',
            'record_date.date'     => 'تاريخ السجل غير صحيح',
            'type.required'        => 'يجب تحديد نوع السلوك',
            'type.in'              => 'نوع السلوك يجب أن يكون: إيجابي، سلبي، أو محايد',
            'description.required' => 'يجب كتابة وصف السلوك',
        ];
    }
}
