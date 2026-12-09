<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreCareLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('record care logs');
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', new InNursery(Child::class)],
            'care_date' => 'required|date',
            'breakfast' => 'nullable|boolean',
            'breakfast_rating' => 'required_with:breakfast|in:all,most,some,none',
            'lunch' => 'nullable|boolean',
            'lunch_rating' => 'required_with:lunch|in:all,most,some,none',
            'snack' => 'nullable|boolean',
            'snack_rating' => 'required_with:snack|in:all,most,some,none',
            'nap_start' => 'nullable|date_format:H:i',
            'nap_end' => 'nullable|date_format:H:i|after_or_equal:nap_start',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required' => 'يجب تحديد الطفل',
            'child_id.in_nursery' => 'الطفل غير موجود',
            'care_date.required' => 'يجب تحديد التاريخ',
            'breakfast_rating.in' => 'تقييم الفطور غير صحيح',
            'lunch_rating.in' => 'تقييم الغداء غير صحيح',
            'snack_rating.in' => 'تقييم السناك غير صحيح',
            'nap_start.date_format' => 'وقت بداية القيلولة يجب أن يكون HH:MM',
            'nap_end.date_format' => 'وقت نهاية القيلولة يجب أن يكون HH:MM',
            'nap_end.after_or_equal' => 'نهاية القيلولة يجب أن تكون بعد بدايتها',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'breakfast' => $this->boolean('breakfast'),
            'lunch' => $this->boolean('lunch'),
            'snack' => $this->boolean('snack'),
            'nap_start' => $this->nap_start === '' ? null : $this->nap_start,
            'nap_end' => $this->nap_end === '' ? null : $this->nap_end,
        ]);
    }
}
