<?php

namespace App\Http\Requests;

use App\Rules\UniquePhone;
use App\Tenancy\NurseryMembership;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Adding a member to a nursery from the platform. The email names an account:
 * one that exists (in this or another nursery) is given a role here, otherwise
 * one is created. The role must be one of this nursery's own roles.
 */
class StoreNurseryUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_super_admin;
    }

    public function rules(): array
    {
        $tenant = $this->route('tenant');

        return [
            'name' => ['required_without:existing_user_id', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', $this->notAlreadyAMember($tenant)],
            'existing_user_id' => ['nullable', 'integer'],
            'phone' => ['nullable', 'string', 'max:20', new UniquePhone($this->integer('existing_user_id') ?: null)],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('tenant_id', $tenant->id)],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('tenant_id', $tenant->id)],
            'password' => ['required_without:existing_user_id', 'nullable', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required_without' => 'يجب إدخال الاسم',
            'email.required' => 'يجب إدخال البريد الإلكتروني',
            'branch_id.exists' => 'الفرع المحدد لا يتبع هذه الروضة',
            'role.required' => 'يجب تحديد الدور',
            'role.exists' => 'الدور المحدد لا يتبع هذه الروضة',
            'password.required_without' => 'هذا البريد جديد — يجب إدخال كلمة مرور',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق',
        ];
    }

    protected function prepareForValidation(): void
    {
        $existing = User::allTenants()->where('email', strtolower((string) $this->email))->first();

        $this->merge([
            'branch_id' => $this->branch_id === '' ? null : $this->branch_id,
            'existing_user_id' => $existing?->id,
        ]);
    }

    /** An account already in this nursery is edited from its own users page, not added twice. */
    private function notAlreadyAMember($tenant): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($tenant): void {
            $existing = User::allTenants()->where('email', $value)->first();

            if ($existing !== null && app(NurseryMembership::class)->belongs($existing, $tenant->id)) {
                $fail('هذا الحساب موجود في هذه الروضة بالفعل');
            }
        };
    }
}
