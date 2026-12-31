<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRouteStopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage transport');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'area' => 'nullable|string|max:255',
            'morning_time' => 'nullable|date_format:H:i',
            'evening_time' => 'nullable|date_format:H:i',
            'stop_order' => ['nullable', 'integer', 'min:1', Rule::unique('route_stops', 'stop_order')->where('bus_route_id', $this->route('route')?->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'stop_order.unique' => 'يوجد محطة أخرى بنفس الترتيب على هذا الخط',
            'name.required' => 'يجب إدخال اسم المحطة',
            'morning_time.date_format' => 'وقت الصباح يجب أن يكون بصيغة HH:MM',
            'evening_time.date_format' => 'وقت المساء يجب أن يكون بصيغة HH:MM',
            'stop_order.integer' => 'ترتيب المحطة يجب أن يكون رقماً',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['stop_order' => $this->stop_order === '' ? null : $this->stop_order]);
    }
}
