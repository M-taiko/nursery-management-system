<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage medications');
    }

    public function rules(): array
    {
        return [
            'is_active' => 'nullable|boolean',
            'instructions' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'instructions.max' => 'التعليمات طويلة جداً',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
