<?php

/*
|--------------------------------------------------------------------------
// رسائل التحقق
|--------------------------------------------------------------------------
// المفاتيح غير المذكورة هنا تُقرأ من ملفات الإنجليزية (لغة الاحتياط).
*/

return [
    'accepted' => 'يجب قبول هذا الحقل.',
    'array' => 'يجب أن يكون هذا الحقل مصفوفة.',
    'boolean' => 'يجب أن يكون هذا الحقل صحيحاً أو خطأ.',
    'confirmed' => 'تأكيد :attribute غير متطابق.',
    'current_password' => 'كلمة المرور الحالية غير صحيحة.',
    'date' => 'يجب أن يكون :attribute تاريخاً صحيحاً.',
    'email' => 'يجب أن يكون :attribute بريداً إلكترونياً صحيحاً.',
    'exists' => ':attribute المحدد غير موجود.',
    'gte' => 'يجب أن يكون :attribute أكبر من أو يساوي :value.',
    'gt' => 'يجب أن يكون :attribute أكبر من :value.',
    'image' => 'يجب أن يكون :attribute صورة.',
    'in' => ':attribute المحدد غير صالح.',
    'integer' => 'يجب أن يكون :attribute رقماً صحيحاً.',
    'lte' => 'يجب أن يكون :attribute أصغر من أو يساوي :value.',
    'lt' => 'يجب أن يكون :attribute أصغر من :value.',
    'max' => [
        'numeric' => 'يجب ألا يكون :attribute أكبر من :max.',
        'file' => 'يجب ألا يكون حجم :attribute أكبر من :max كيلوبايت.',
        'string' => 'يجب ألا يكون :attribute أطول من :max حرفاً.',
        'array' => 'يجب ألا يحتوي :attribute على أكثر من :max عناصر.',
    ],
    'mimes' => 'يجب أن يكون :attribute ملفاً من نوع: :values.',
    'min' => [
        'numeric' => 'يجب أن يكون :attribute على الأقل :min.',
        'file' => 'يجب أن يكون حجم :attribute على الأقل :min كيلوبايت.',
        'string' => 'يجب أن يتكون :attribute من :min أحرف على الأقل.',
        'array' => 'يجب أن يحتوي :attribute على :min عناصر على الأقل.',
    ],
    'not_in' => ':attribute المحدد غير صالح.',
    'numeric' => 'يجب أن يكون :attribute رقماً.',
    'password' => [
        'letters' => 'يجب أن تحتوي :attribute على حرف واحد على الأقل.',
        'mixed' => 'يجب أن تحتوي :attribute على حرف كبير وحرف صغير على الأقل.',
        'numbers' => 'يجب أن تحتوي :attribute على رقم واحد على الأقل.',
        'symbols' => 'يجب أن تحتوي :attribute على رمز واحد على الأقل.',
        'uncompromised' => 'يبدو أن :attribute ظهرت في تسريب بيانات. اختر :attribute أخرى.',
    ],
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => ':attribute مطلوب.',
    'required_if' => ':attribute مطلوب عندما يكون :other :value.',
    'required_unless' => ':attribute مطلوب ما لم يكن :other :values.',
    'required_with' => ':attribute مطلوب عندما يكون :values موجوداً.',
    'size' => [
        'numeric' => 'يجب أن يكون :attribute بحجم :size.',
        'file' => 'يجب أن يكون حجم :attribute :size كيلوبايت.',
        'string' => 'يجب أن يتكون :attribute من :size حرفاً.',
    ],
    'unique' => ':attribute مستخدم بالفعل.',
    'uploaded' => 'فشل رفع :attribute.',
    'url' => 'يجب أن تكون صيغة :attribute رابطاً صحيحاً.',

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    'attributes' => [
        'name' => 'الاسم',
        'name_ar' => 'الاسم بالعربية',
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'current_password' => 'كلمة المرور الحالية',
        'password_confirmation' => 'تأكيد كلمة المرور',
        'phone' => 'رقم الهاتف',
        'amount' => 'المبلغ',
        'price' => 'السعر',
        'title' => 'العنوان',
        'description' => 'الوصف',
        'notes' => 'الملاحظات',
        'reason' => 'السبب',
        'status' => 'الحالة',
        'address' => 'العنوان',
        'code' => 'الكود',
        'role' => 'الدور',
        'branch_id' => 'الفرع',
        'child_id' => 'الطفل',
        'classroom_id' => 'الفصل',
        'stage_id' => 'المرحلة',
        'parent_id' => 'ولي الأمر',
        'user_id' => 'الموظف',
        'date' => 'التاريخ',
        'due_date' => 'تاريخ الاستحقاق',
        'start_date' => 'تاريخ البدء',
        'end_date' => 'تاريخ الانتهاء',
    ],
];
