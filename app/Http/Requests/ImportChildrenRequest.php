<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportChildrenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_super_admin || $this->user()->can('manage children');
    }

    public function rules(): array
    {
        return [
            'sheet' => 'required|file|mimes:xlsx,xls|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'sheet.required' => 'اختر ملف Excel لاستيراده',
            'sheet.file' => 'الملف المرفوع غير صالح',
            'sheet.mimes' => 'الملف يجب أن يكون Excel بصيغة .xlsx أو .xls',
            'sheet.max' => 'حجم الملف يجب ألا يتجاوز 5 ميجابايت',
        ];
    }
}
