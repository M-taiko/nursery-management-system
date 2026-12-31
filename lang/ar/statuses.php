<?php

// Domain status/enum catalogue — the label() helper and <x-z.status> read it.
return [
    // billing
    'paid' => 'مدفوعة',
    'pending' => 'قيد الانتظار',
    'partial' => 'مدفوعة جزئياً',
    'overdue' => 'متأخرة',
    'cancelled' => 'ملغاة',
    'draft' => 'مسودة',
    'approved' => 'معتمدة',
    'rejected' => 'مرفوضة',

    // frequency
    'monthly' => 'شهري',
    'weekly' => 'أسبوعي',
    'daily' => 'يومي',
    'quarterly' => 'ربع سنوي',
    'semi_annual' => 'نصف سنوي',
    'annual' => 'سنوي',
    'one_time' => 'مرة واحدة',

    // attendance type
    'full_day' => 'يوم كامل',
    'half_day' => 'نصف يوم',

    // fee item kinds
    'registration' => 'تسجيل',
    'activity' => 'أنشطة',
    'bus' => 'باص',
    'meal' => 'وجبات',
    'other' => 'أخرى',
    'rent' => 'إيجار',
    'utilities' => 'مرافق',
    'salaries' => 'رواتب',
    'supplies' => 'مستلزمات',
    'maintenance' => 'صيانة',
    'marketing' => 'دعاية',
    'transport' => 'نقل',

    // payment methods
    'cash' => 'نقدي',
    'bank_transfer' => 'تحويل بنكي',
    'card' => 'بطاقة',
    'online' => 'إلكتروني',

    // children & people
    'active' => 'نشط',
    'inactive' => 'غير نشط',
    'graduated' => 'متخرج',
    'withdrawn' => 'منسحب',
    'male' => 'ذكر',
    'female' => 'أنثى',

    // attendance
    'present' => 'حاضر',
    'absent' => 'غائب',
    'late' => 'متأخر',
    'excused' => 'بعذر',
    'holiday' => 'عطلة',
    'leave' => 'إجازة',
    'manual' => 'يدوي',
    'qr' => 'QR',

    // subscriptions
    'paused' => 'موقوف',
    'expired' => 'منتهي',

    // trips
    'scheduled' => 'مجدولة',
    'in_progress' => 'جارية',
    'completed' => 'مكتملة',
    'waiting' => 'في الانتظار',
    'picked' => 'استقل الباص',
    'dropped' => 'نزل من الباص',
    'morning' => 'صباحية',
    'evening' => 'مسائية',
    'both' => 'الاتجاهان',

    // incidents
    'injury' => 'إصابة',
    'illness' => 'وعكة صحية',
    'accident' => 'حادث',
    'minor' => 'بسيطة',
    'moderate' => 'متوسطة',
    'severe' => 'شديدة',

    // care ratings
    'all' => 'أكل كل شيء',
    'most' => 'أكل معظمها',
    'some' => 'أكل قليلاً',
    'none' => 'لم يأكل',
    'good' => 'جيد',
    'fair' => 'مقبول',
    'poor' => 'ضعيف',

    // levels
    'excellent' => 'ممتاز',
    'very_good' => 'جيد جداً',
    'good' => 'جيد',
    'average' => 'متوسط',
    'needs_improvement' => 'يحتاج تحسين',

    // skill areas
    'educational' => 'تعليمية',
    'social' => 'اجتماعية',
    'behavioral' => 'سلوكية',
    'physical' => 'حركية',
    'language' => 'لغوية',

    // behavior
    'positive' => 'إيجابي',
    'negative' => 'سلبي',
    'neutral' => 'محايد',

    // homework
    'done' => 'أدى الواجب',
    'homework_partial' => 'أدى جزءاً',
    'not_done' => 'لم يؤده',

    // payroll
    'approved' => 'معتمد',

    // audit actions
    'created' => 'إنشاء',
    'updated' => 'تعديل',
    'deleted' => 'حذف',
    'logged_in' => 'تسجيل دخول',
    'logged_out' => 'تسجيل خروج',

    // HR
    'annual' => 'سنوية',
    'sick' => 'مرضية',
    'unpaid' => 'بدون راتب',
    'emergency' => 'طارئة',
    'maternity' => 'وضع',

    // invoice line kinds
    'plan' => 'اشتراك',
    'addon' => 'خدمة إضافية',
    'discount' => 'خصم',
    'adjustment' => 'تسوية',

    // voucher types
    'receipt' => 'قبض',
    'payment' => 'صرف',

    'news' => 'خبر',
    'daily_alert' => 'تنبيه يومي',
    'seasonal_alert' => 'تنبيه موسمي',
    'photo_album' => 'صور',
];
