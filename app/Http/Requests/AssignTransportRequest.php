<?php

namespace App\Http\Requests;

use App\Models\BusRoute;
use App\Models\RouteStop;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A child's place on a bus. The form offers one list of "route — stop" places, sent as "route" or "route:stop". */
class AssignTransportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage transport');
    }

    protected function prepareForValidation(): void
    {
        [$route, $stop] = [...explode(':', is_string($this->input('place')) ? $this->input('place') : '', 2), null];

        $this->merge(['bus_route_id' => $route ?: null, 'route_stop_id' => $stop ?: null]);
    }

    public function rules(): array
    {
        return [
            'bus_route_id' => ['required', 'integer', new InNursery(BusRoute::class), $this->hasASeat(...)],
            'route_stop_id' => ['nullable', 'integer', Rule::exists(RouteStop::class, 'id')->where('bus_route_id', $this->input('bus_route_id'))],
            'direction' => ['required', Rule::in(['both', 'morning', 'evening'])],
        ];
    }

    public function messages(): array
    {
        return [
            'bus_route_id.required' => 'اختر خط الباص',
            'route_stop_id.exists' => 'المحطة لا تتبع هذا الخط',
            'direction.required' => 'اختر الاتجاه',
        ];
    }

    private function hasASeat(string $attribute, mixed $value, \Closure $fail): void
    {
        $route = BusRoute::find($value);
        $riders = $route?->assignments()->active()->where('child_id', '!=', $this->route('child')->id)->whereHas('child')->count();

        if ($route !== null && $riders >= $route->capacity) {
            $fail("خط «{$route->name}» مكتمل: {$route->capacity} مقعداً");
        }
    }
}
