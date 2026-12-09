<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreBusRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage transport');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'vehicle_plate' => 'required|string|max:20',
            'capacity' => 'required|integer|min:1|max:100',
            'driver_id' => ['nullable', new InNursery(User::class)],
            'supervisor_id' => ['nullable', new InNursery(User::class)],
            'driver_phone' => 'nullable|string|max:20',
            'supervisor_phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'يجب إدخال اسم الخط',
            'vehicle_plate.required' => 'يجب إدخال رقم المركبة',
            'capacity.required' => 'يجب إدخال سعة المركبة',
            'capacity.min' => 'السعة يجب أن تكون أكبر من صفر',
            'driver_id.in_nursery' => 'السائق غير موجود',
            'supervisor_id.in_nursery' => 'المشرف غير موجود',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'driver_id' => $this->driver_id === '' ? null : $this->driver_id,
            'supervisor_id' => $this->supervisor_id === '' ? null : $this->supervisor_id,
        ]);
    }
}
