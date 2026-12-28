<?php

namespace Database\Seeders\Bulk;

/** Egyptian names the bulk accounts and children are drawn from. */
final class NamePools
{
    public const MALE = ['أحمد', 'محمد', 'عمر', 'يوسف', 'آدم', 'زياد', 'سليم', 'كريم', 'خالد', 'مصطفى', 'عبدالرحمن', 'حمزة', 'إبراهيم', 'مالك', 'ياسين', 'تامر', 'هاني', 'شريف'];

    public const FEMALE = ['ياسمين', 'ليان', 'جنى', 'ملك', 'سلمى', 'مريم', 'هنا', 'جود', 'ملكة', 'فريدة', 'نورة', 'ريم', 'لينا', 'سالي', 'حبيبة', 'نهى', 'مروة', 'أمنية'];

    public const FAMILY = ['حسن', 'إبراهيم', 'عادل', 'سمير', 'نور', 'رفعت', 'جمال', 'عبد الرحمن', 'منصور', 'فتحي', 'طارق', 'كمال', 'سعيد', 'شاهين', 'عبد العزيز', 'السيد', 'عاشور', 'درويش', 'حسنين', 'الشريف', 'أبو زيد', 'الخطيب'];

    public const FEMALE_STAFF = ['هدى', 'فاطمة', 'سارة', 'منال', 'إيمان', 'رجاء', 'ابتسام', 'عبير', 'شيماء', 'غادة', 'هبة', 'دينا'];

    public static function person(string $gender): string
    {
        return self::pick($gender === 'male' ? self::MALE : self::FEMALE).' '.self::pick(self::FAMILY);
    }

    public static function staffWoman(): string
    {
        return self::pick(self::FEMALE_STAFF).' '.self::pick(self::FAMILY);
    }

    public static function staffMan(): string
    {
        return self::pick(self::MALE).' '.self::pick(self::FAMILY);
    }

    private static function pick(array $values): mixed
    {
        return Lottery::pick($values);
    }
}
