<?php

namespace App\Support;

/**
 * The columns of the children import sheet, in template order: the field name each
 * column fills, its Arabic header, the values it accepts, and — where a short list
 * applies — the options offered as a dropdown. The template writer and the sheet
 * reader both read this, so a header can never drift between them.
 */
final class ChildImportColumns
{
    public const SHEET = 'الأطفال';

    public const GUIDE_SHEET = 'إرشادات';

    /** A sheet holds at most this many children; the dropdowns and date formats are prepared for as many rows. */
    public const MAX_ROWS = 500;

    public const GENDERS = ['ذكر', 'أنثى'];

    public const STATUSES = ['نشط', 'غير نشط', 'متخرج', 'منسحب'];

    public const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** field => [header, accepted values, dropdown options or null]. */
    public const COLUMNS = [
        'parent_name' => ['اسم ولي الأمر', 'الاسم الكامل. للأطفال الذين يشتركون في ولي الأمر واحد اكتب نفس البريد الإلكتروني في كل صف', null],
        'parent_email' => ['البريد الإلكتروني لولي الأمر', 'بريد صحيح. إن كان مسجلاً ولياً لأمر في هذه الروضة يُربط الطفل بحسابه ولا يُنشأ حساب جديد', null],
        'parent_phone' => ['هاتف ولي الأمر', 'اختياري', null],
        'parent_password' => ['كلمة مرور ولي الأمر', 'اختياري، للحساب الجديد فقط (8 أحرف على الأقل). إن تُركت يُنشأ الحساب بكلمة عشوائية ويستعيدها ولي الأمر من «نسيت كلمة المرور؟»', null],
        'child_name' => ['اسم الطفل', 'الاسم الكامل', null],
        'child_name_ar' => ['الاسم بالعربية', 'اختياري', null],
        'birth_date' => ['تاريخ الميلاد', 'تاريخ قبل اليوم، مثل 2022-04-15 أو 15/04/2022', null],
        'gender' => ['الجنس', 'ذكر أو أنثى', self::GENDERS],
        'stage' => ['المرحلة', 'اسم مرحلة مسجل في الروضة كما هو', null],
        'classroom' => ['الفصل', 'اسم فصل مسجل في الروضة يتبع المرحلة المكتوبة في نفس الصف', null],
        'enrollment_date' => ['تاريخ الالتحاق', 'اختياري، تاريخ؛ إن تُرك يُعتبر اليوم', null],
        'status' => ['الحالة', 'اختياري؛ إن تُركت يُعتبر الطفل نشطاً', self::STATUSES],
        'national_id' => ['الرقم القومي', 'اختياري، غير مستخدم لطفل آخر', null],
        'blood_type' => ['فصيلة الدم', 'اختياري', self::BLOOD_TYPES],
        'allergies' => ['الحساسية', 'اختياري', null],
        'medical_notes' => ['ملاحظات طبية', 'اختياري', null],
        'emergency_contact' => ['جهة الاتصال للطوارئ', 'اختياري', null],
        'emergency_phone' => ['هاتف الطوارئ', 'اختياري', null],
    ];

    public const DATE_FIELDS = ['birth_date', 'enrollment_date'];

    /** Headers that must be in row 1 for the sheet to be read at all. */
    public const REQUIRED = ['parent_name', 'parent_email', 'child_name', 'birth_date', 'gender', 'stage', 'classroom'];

    public static function header(string $field): string
    {
        return self::COLUMNS[$field][0];
    }

    public static function headers(): array
    {
        return array_map(fn (array $column) => $column[0], self::COLUMNS);
    }
}
