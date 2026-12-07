<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage children');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'relation' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
            'national_id' => 'nullable|string|max:30',
            'is_active' => 'boolean',
            'notes' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم شخص الاستلام مطلوب',
            'relation.required' => 'درجة القرابة مطلوبة',
        ];
    }
}
