<?php

namespace App\Http\Requests;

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
            'code' => 'required|string|max:12',
            'released_to' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'أدخل رمز الطفل من البطاقة أو الماسح',
        ];
    }
}
