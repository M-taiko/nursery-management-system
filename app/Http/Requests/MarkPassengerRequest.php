<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MarkPassengerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record trips');
    }

    public function rules(): array
    {
        return [
            'action' => 'required|in:picked,dropped',
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'يجب تحديد الإجراء',
            'action.in' => 'الإجراء غير صحيح',
        ];
    }
}
