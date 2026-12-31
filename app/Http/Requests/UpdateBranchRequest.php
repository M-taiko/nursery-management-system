<?php

namespace App\Http\Requests;

use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage settings');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:20', Rule::unique('branches', 'code')->where('tenant_id', app(TenantContext::class)->tenantId())->ignore($this->route('branch')?->id)],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'كود الفرع مستخدم لفرع آخر',
            'name.required' => 'يجب إدخال اسم الفرع',
            'code.required' => 'يجب إدخال كود الفرع',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
