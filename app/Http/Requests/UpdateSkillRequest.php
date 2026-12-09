<?php

namespace App\Http\Requests;

use App\Models\Stage;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage skills');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'area' => 'required|in:educational,social,behavioral,physical,language',
            'stage_id' => ['nullable', new InNursery(Stage::class)],
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'يجب إدخال اسم المهارة',
            'area.required' => 'يجب تحديد مجال المهارة',
            'area.in' => 'مجال المهارة غير صحيح',
            'stage_id.in_nursery' => 'المرحلة غير موجودة',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'stage_id' => $this->stage_id === '' ? null : $this->stage_id,
        ]);
    }
}
