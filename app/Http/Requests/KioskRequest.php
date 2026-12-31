<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class KioskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record attendance');
    }

    public function rules(): array
    {
        return [
            'code' => 'required_without:child_id|nullable|string|max:255',
            'child_id' => ['nullable', 'integer', new InNursery(Child::class)],
            'released_to' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required_without' => __('attendance.code_required'),
        ];
    }
}
