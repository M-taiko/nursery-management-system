<?php

namespace App\Http\Requests;

use App\Models\Classroom;
use App\Models\Stage;
use App\Models\User;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin || $this->user()->can('manage children');
    }

    public function rules(): array
    {
        $childId = $this->route('child')?->id;

        return [
            'name'              => 'required|string|max:255',
            'name_ar'           => 'nullable|string|max:255',
            'birth_date'        => 'required|date|before:today',
            'gender'            => 'required|in:male,female',
            'national_id'       => "nullable|string|max:20|unique:children,national_id,{$childId}",
            'medical_notes'     => 'nullable|string|max:1000',
            'allergies'         => 'nullable|string|max:500',
            'blood_type'        => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone'   => 'nullable|string|max:20',
            'photo_consent'     => 'boolean',
            'parent_id'         => ['required', new InNursery(User::class)],
            'stage_id'          => ['required', new InNursery(Stage::class)],
            'classroom_id'      => ['required', new InNursery(Classroom::class)],
            'enrollment_date'   => 'required|date',
            'status'            => 'required|in:active,inactive,graduated',
            'photo'             => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'          => 'اسم الطفل مطلوب',
            'birth_date.required'    => 'تاريخ الميلاد مطلوب',
            'birth_date.before'      => 'تاريخ الميلاد يجب أن يكون قبل اليوم',
            'gender.required'        => 'الجنس مطلوب',
            'national_id.unique'     => 'رقم الهوية الوطنية مستخدم مسبقاً',
            'parent_id.required'     => 'يجب تحديد ولي الأمر',
            'stage_id.required'      => 'يجب تحديد المرحلة',
            'classroom_id.required'  => 'يجب تحديد الفصل',
            'enrollment_date.required' => 'تاريخ الالتحاق مطلوب',
            'status.required'        => 'حالة الطفل مطلوبة',
            'photo.max'              => 'حجم الصورة يجب ألا يتجاوز 2 ميجابايت',
        ];
    }
}
