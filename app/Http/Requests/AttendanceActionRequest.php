<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record attendance');
    }

    public function rules(): array
    {
        return [
            'child_id' => ['nullable', 'integer', new InNursery(Child::class)],
            'code' => 'nullable|string|max:12',
            'released_to' => 'nullable|string|max:255',
            // The pickup person must be one of the child being released, never somebody else's.
            'authorized_pickup_id' => ['nullable', 'integer', Rule::exists('authorized_pickups', 'id')->where('child_id', $this->input('child_id'))],
            'status' => 'nullable|in:present,absent,late,excused,holiday',
            'notes' => 'nullable|string|max:500',
        ];
    }
}
