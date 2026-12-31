<?php

namespace App\Http\Requests;

use App\Rules\UniquePhone;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

/**
 * Shared rules for an account managed from the platform's users page: its
 * details, whether it runs the platform, and the nurseries it belongs to with
 * its role in each. The email either names a new account or this one.
 */
abstract class PlatformUserRequest extends FormRequest
{
    abstract protected function userId(): ?int;

    /** Whether the email may already belong to an account: adding fills that account in, editing never takes another's email. */
    abstract protected function mayNameAnotherAccount(): bool;

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_super_admin;
    }

    /** The account itself; the password rule is each request's to add. */
    protected function accountRules(): array
    {
        return [
            'name' => ['required_without:existing_user_id', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', $this->emailBelongsToNoOtherAccount()],
            'existing_user_id' => ['nullable', 'integer'],
            'phone' => ['nullable', 'string', 'max:20', new UniquePhone($this->integer('existing_user_id') ?: (int) $this->route('user') ?: null)],
            'is_super_admin' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'memberships' => ['present', 'array', 'max:20'],
            'memberships.*.tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'memberships.*.role' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** Each membership needs a role of its own nursery, and a nursery appears once. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $seen = [];

            foreach ($this->input('memberships', []) as $index => $membership) {
                $nurseryId = $membership['tenant_id'] ?? null;
                $role = $membership['role'] ?? null;

                if (blank($nurseryId) && blank($role)) {
                    continue;
                }

                if (blank($nurseryId) || blank($role)) {
                    $validator->errors()->add("memberships.$index.role", 'اختر الروضة والدور معاً');

                    continue;
                }

                if (! Role::where('name', $role)->where('tenant_id', $nurseryId)->exists()) {
                    $validator->errors()->add("memberships.$index.role", 'هذا الدور لا يتبع الروضة المختارة');
                }

                if (in_array((int) $nurseryId, $seen, true)) {
                    $validator->errors()->add("memberships.$index.tenant_id", 'الروضة مذكورة مرتين — دور واحد في كل روضة');
                }

                $seen[] = (int) $nurseryId;
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.required_without' => 'يجب إدخال الاسم',
            'email.required' => 'يجب إدخال البريد الإلكتروني',
            'email.email' => 'البريد الإلكتروني غير صحيح',
            'password.required_without' => 'هذا البريد جديد — يجب إدخال كلمة مرور',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق',
        ];
    }

    /**
     * The nurseries and roles the form asked for: nursery id => role name.
     *
     * @return array<int, string>
     */
    public function memberships(): array
    {
        $roles = [];

        foreach ($this->validated()['memberships'] as $membership) {
            if (! blank($membership['tenant_id'] ?? null) && ! blank($membership['role'] ?? null)) {
                $roles[(int) $membership['tenant_id']] = $membership['role'];
            }
        }

        return $roles;
    }

    protected function prepareForValidation(): void
    {
        // An account that already exists under this email is filled in — never duplicated.
        // Resolved before the validator reads its data, so "required without it" can see it.
        $existing = User::allTenants()->where('email', strtolower((string) $this->email))->first();

        $this->merge(['existing_user_id' => $existing !== null && $existing->id !== $this->userId() ? $existing->id : null]);
    }

    /** One account per email: an account's email can't be given to another one. */
    private function emailBelongsToNoOtherAccount(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if ($this->mayNameAnotherAccount()) {
                return;
            }

            $existing = User::allTenants()->where('email', $value)->first();

            if ($existing !== null && $existing->id !== $this->userId()) {
                $fail('هذا البريد لحساب آخر — كل حساب له بريد واحد');
            }
        };
    }
}
