<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreChildPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin || $this->user()->can('upload child photos');
    }

    public function rules(): array
    {
        return [
            'child_id'    => ['required', new InNursery(Child::class)],
            'photos'      => 'required|array|min:1',
            'photos.*'    => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'activity'    => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'photo_date'  => 'required|date',
        ];
    }

    public function messages(): array
    {
        return [
            'child_id.required'    => 'يجب تحديد الطفل',
            'child_id.in_nursery'      => 'الطفل المحدد غير موجود',
            'photos.required'      => 'يجب رفع صورة واحدة على الأقل',
            'photos.*.image'       => 'الملف يجب أن يكون صورة',
            'photos.*.mimes'       => 'صيغة الصورة يجب أن تكون: jpeg, png, jpg, webp',
            'photos.*.max'         => 'حجم الصورة يجب ألا يتجاوز 5 ميجابايت',
            'photo_date.required'  => 'يجب تحديد تاريخ الصورة',
        ];
    }
}
