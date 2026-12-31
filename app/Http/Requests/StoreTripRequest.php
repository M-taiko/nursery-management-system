<?php

namespace App\Http\Requests;

use App\Models\BusRoute;
use App\Models\User;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record trips');
    }

    public function rules(): array
    {
        return [
            'bus_route_id' => ['required', new InNursery(BusRoute::class)],
            'trip_date' => ['required', 'date', Rule::unique('trips', 'trip_date')
                ->where('bus_route_id', $this->input('bus_route_id'))
                ->where('direction', $this->input('direction'))],
            'direction' => 'required|in:morning,evening',
            'supervisor_id' => ['nullable', new InNursery(User::class)],
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'trip_date.unique' => 'توجد رحلة لهذا الخط في نفس اليوم والاتجاه',
            'bus_route_id.required' => 'يجب تحديد الخط',
            'bus_route_id.in_nursery' => 'الخط غير موجود',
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
