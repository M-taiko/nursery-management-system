<?php

namespace App\Support;

/**
 * Validation rules for one authorized pickup person, shared by the per-child
 * dialog and the pickup rows on the new-child form.
 */
final class AuthorizedPickupFields
{
    const MAX_PER_CHILD = 10;

    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix . 'name' => 'required|string|max:255',
            $prefix . 'relation' => 'required|string|max:100',
            $prefix . 'phone' => 'nullable|string|max:30',
            $prefix . 'national_id' => 'nullable|string|max:30',
            $prefix . 'is_active' => 'boolean',
            $prefix . 'notes' => 'nullable|string|max:500',
        ];
    }

    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix . 'name.required' => 'اسم شخص الاستلام مطلوب',
            $prefix . 'relation.required' => 'درجة القرابة مطلوبة',
        ];
    }
}
