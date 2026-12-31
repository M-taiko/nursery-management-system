<?php

namespace App\Http\Requests;

use App\Models\Child;
use App\Rules\InNursery;
use App\Rules\PictureOrVideo;
use Illuminate\Foundation\Http\FormRequest;

class StoreChildPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin || $this->user()->canAny(['upload child photos', 'manage child photos']);
    }

    public function rules(): array
    {
        return [
            'child_id'    => ['required', new InNursery(Child::class)],
            'photos'      => 'required|array|min:1',
            'photos.*'    => ['required', 'file', new PictureOrVideo()],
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
            'photos.*.uploaded'    => 'تعذر رفع أحد الملفات — الحد الأقصى 50 ميجابايت للفيديو و5 ميجابايت للصورة',
            'photo_date.required'  => 'يجب تحديد تاريخ الصورة',
        ];
    }
}
