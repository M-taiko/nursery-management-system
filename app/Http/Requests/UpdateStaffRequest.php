<?php

namespace App\Http\Requests;

use App\Rules\UniquePhone;
use App\Tenancy\TenantContext;
use App\Models\Branch;
use App\Models\Classroom;
use App\Models\Subject;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage users');
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:20', new UniquePhone($userId)],
            'password' => ['nullable', Password::defaults()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('tenant_id', app(TenantContext::class)->tenantId())],
            'branch_id' => ['nullable', new InNursery(Branch::class)],
            'job_title' => 'nullable|string|max:255',
            'hire_date' => 'nullable|date',
            'base_salary' => 'nullable|numeric|min:0',
            'national_id' => 'nullable|string|max:20',
            'is_active' => 'nullable|boolean',
            'assignments' => 'nullable|array',
            'assignments.*.subject_id' => ['nullable', new InNursery(Subject::class)],
            'assignments.*.classroom_id' => ['nullable', new InNursery(Classroom::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'يجب إدخال الاسم',
            'email.required' => 'يجب إدخال البريد الإلكتروني',
            'email.unique' => 'هذا البريد مستخدم بالفعل',
            'role.required' => 'يجب تحديد الدور الوظيفي',
            'role.exists' => 'الدور المحدد غير موجود',
            'branch_id.in_nursery' => 'الفرع المحدد غير موجود',
            'base_salary.min' => 'الراتب لا يمكن أن يكون سالباً',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'base_salary' => $this->base_salary === '' ? null : $this->base_salary,
            'branch_id' => $this->branch_id === '' ? null : $this->branch_id,
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
