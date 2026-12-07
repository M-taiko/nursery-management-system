<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MarkStaffAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('view staff');
    }

    public function rules(): array
    {
        return [
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'status' => 'required|in:present,absent,late',
            'check_in_at' => 'nullable|date_format:H:i',
            'check_out_at' => 'nullable|date_format:H:i|after_or_equal:check_in_at',
            'notes' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'يجب تحديد الموظف',
            'user_id.exists' => 'الموظف غير موجود',
            'date.required' => 'يجب تحديد التاريخ',
            'status.required' => 'يجب تحديد حالة الحضور',
            'status.in' => 'حالة الحضور غير صحيحة',
            'check_in_at.date_format' => 'وقت الحضور يجب أن يكون بصيغة HH:MM',
            'check_out_at.date_format' => 'وقت الانصراف يجب أن يكون بصيغة HH:MM',
            'check_out_at.after_or_equal' => 'وقت الانصراف يجب أن يكون بعد وقت الحضور',
        ];
    }
}
