<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record attendance');
    }

    public function rules(): array
    {
        return [
            'child_id' => 'nullable|integer|exists:children,id',
            'code' => 'nullable|string|max:12',
            'released_to' => 'nullable|string|max:255',
            'authorized_pickup_id' => 'nullable|integer|exists:authorized_pickups,id',
            'status' => 'nullable|in:present,absent,late,excused,holiday',
            'notes' => 'nullable|string|max:500',
        ];
    }
}
