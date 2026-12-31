<?php

namespace App\Http\Requests;

use App\Models\Classroom;
use App\Models\Stage;
use App\Models\User;
use App\Rules\InNursery;
use App\Rules\UniquePhone;
use App\Support\AuthorizedPickupFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin || $this->user()->can('manage children');
    }

    /**
     * Pickup rows the user left untouched must not fail the whole form:
     * a row with neither a name nor a relation is dropped before validation.
     */
    protected function prepareForValidation(): void
    {
        // Keys stay as typed: the failed form is re-rendered from the original input, and an
        // error reported under a shifted key would land beside the wrong row.
        $pickups = collect($this->input('pickups', []))
            ->reject(fn ($pickup) => blank($pickup['name'] ?? null) && blank($pickup['relation'] ?? null))
            ->all();

        $this->merge([
            'pickups' => $pickups,
            'pickup_code' => strtoupper(trim((string) $this->input('pickup_code'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name'              => 'required|string|max:255',
            'name_ar'           => 'nullable|string|max:255',
            'birth_date'        => 'required|date|before:today',
            'gender'            => 'required|in:male,female',
            'national_id'       => 'nullable|string|max:20|unique:children,national_id',
            'medical_notes'     => 'nullable|string|max:1000',
            'allergies'         => 'nullable|string|max:500',
            'blood_type'        => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone'   => 'nullable|string|max:20',
            'photo_consent'     => 'boolean',
            // The guardian is either an existing account or one typed in beside the child.
            'parent_id'         => ['nullable', 'required_without:guardian.name', new InNursery(User::class)],
            'guardian.name'     => 'nullable|required_without:parent_id|string|max:255',
            'guardian.phone'    => ['nullable', 'required_without:parent_id', 'string', 'max:30', new UniquePhone],
            'guardian.email'    => 'nullable|string|lowercase|email|max:255|unique:users,email',
            'guardian.password' => ['nullable', Password::min(8)->letters()->numbers()],
            'pickup_code'       => ['nullable', 'string', 'alpha_num:ascii', 'max:12', Rule::unique('children', 'pickup_code')],
            'stage_id'          => ['required', new InNursery(Stage::class)],
            'classroom_id'      => ['required', new InNursery(Classroom::class)],
            'enrollment_date'   => 'required|date',
            'status'            => 'required|in:active,inactive,graduated,withdrawn',
            'photo'             => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'pickups'           => 'nullable|array|max:' . AuthorizedPickupFields::MAX_PER_CHILD,
        ] + AuthorizedPickupFields::rules('pickups.*.');
    }

    public function messages(): array
    {
        return [
            'pickup_code.unique' => 'رمز بطاقة الاستلام مستخدم لطفل آخر',
            'pickup_code.alpha_num' => 'رمز بطاقة الاستلام حروف إنجليزية وأرقام فقط',
            'name.required'          => 'اسم الطفل مطلوب',
            'birth_date.required'    => 'تاريخ الميلاد مطلوب',
            'birth_date.before'      => 'تاريخ الميلاد يجب أن يكون قبل اليوم',
            'gender.required'        => 'الجنس مطلوب',
            'gender.in'              => 'الجنس يجب أن يكون: ذكر أو أنثى',
            'national_id.unique'     => 'رقم الهوية الوطنية مستخدم مسبقاً',
            'parent_id.required_without' => 'اختر ولي أمر موجوداً أو أنشئ حساباً جديداً',
            'parent_id.in_nursery'   => 'ولي الأمر المحدد غير موجود',
            'guardian.name.required_without' => 'اسم ولي الأمر الجديد مطلوب',
            'guardian.phone.required_without' => 'رقم هاتف ولي الأمر الجديد مطلوب — يُستخدم لتسجيل الدخول',
            'guardian.email.email'   => 'البريد الإلكتروني غير صحيح',
            'guardian.email.unique'  => 'هذا البريد مستخدم بالفعل',
            'guardian.password.min'  => 'كلمة المرور 8 أحرف على الأقل',
            'stage_id.required'      => 'يجب تحديد المرحلة',
            'classroom_id.required'  => 'يجب تحديد الفصل',
            'enrollment_date.required' => 'تاريخ الالتحاق مطلوب',
            'status.required'        => 'حالة الطفل مطلوبة',
            'photo.image'            => 'الملف يجب أن يكون صورة',
            'photo.max'              => 'حجم الصورة يجب ألا يتجاوز 2 ميجابايت',
            'pickups.max'            => 'لا يمكن إضافة أكثر من :max أشخاص استلام دفعة واحدة',
        ] + AuthorizedPickupFields::messages('pickups.*.');
    }
}
