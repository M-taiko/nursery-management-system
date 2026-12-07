<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record trips');
    }

    public function rules(): array
    {
        return [
            'bus_route_id' => 'required|exists:bus_routes,id',
            'trip_date' => 'required|date',
            'direction' => 'required|in:morning,evening',
            'supervisor_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'bus_route_id.required' => 'يجب تحديد الخط',
            'bus_route_id.exists' => 'الخط غير موجود',
            'trip_date.required' => 'يجب تحديد تاريخ الرحلة',
            'direction.required' => 'يجب تحديد اتجاه الرحلة',
            'direction.in' => 'اتجاه الرحلة غير صحيح',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['supervisor_id' => $this->supervisor_id === '' ? null : $this->supervisor_id]);
    }
}
