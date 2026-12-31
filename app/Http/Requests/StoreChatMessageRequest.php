<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => 'required|string|max:2000',
            'after' => 'nullable|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => __('chat.body_required'),
            'body.max' => __('chat.body_max'),
        ];
    }
}
