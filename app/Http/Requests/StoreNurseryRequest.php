<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** The email is the nursery's manager: an existing account is added to the nursery as its manager, otherwise one is created. */
class StoreNurseryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_super_admin;
    }

    public function rules(): array
    {
        return [
            'nursery_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'branch_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'existing_user_id' => ['nullable', 'integer'],
            'password' => ['required_without:existing_user_id', 'nullable', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'nursery_name.required' => 'يجب إدخال اسم الروضة',
            'branch_name.required' => 'يجب إدخال اسم المقر',
            'email.required' => 'يجب إدخال بريد المدير',
            'email.email' => 'بريد المدير غير صحيح',
            'password.required_without' => 'هذا البريد جديد — يجب إدخال كلمة مرور للمدير',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق',
        ];
    }

    protected function prepareForValidation(): void
    {
        // An account that already exists under this email becomes the manager —
        // one email may run several nurseries — so no password is asked for.
        $existing = User::allTenants()->where('email', strtolower((string) $this->email))->first();

        $this->merge(['existing_user_id' => $existing?->id]);
    }
}
