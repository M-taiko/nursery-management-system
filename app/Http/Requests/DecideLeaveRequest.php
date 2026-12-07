<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecideLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage leaves');
    }

    public function rules(): array
    {
        return [
            'decision' => 'required|in:approved,rejected',
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'يجب تحديد القرار',
            'decision.in' => 'القرار غير صحيح',
        ];
    }
}
