<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Whether an account has left records behind. The database deletes an account's
 * rows along with it — a guardian's children, every expense an accountant typed —
 * so such an account is deactivated, never deleted.
 */
class AccountHistory
{
    private const RECORDS = [
        'children' => ['parent_id'],
        'chat_messages' => ['guardian_id'],
        'payments' => ['received_by'],
        'expenses' => ['recorded_by'],
        'vouchers' => ['recorded_by'],
        'payroll_payments' => ['user_id'],
        'penalties' => ['user_id', 'recorded_by'],
        'leaves' => ['user_id'],
        'staff_attendances' => ['user_id'],
        'daily_evaluations' => ['teacher_id'],
        'behavior_records' => ['teacher_id'],
        'child_photos' => ['uploaded_by'],
        'daily_care_logs' => ['recorded_by'],
        'incidents' => ['recorded_by'],
        'medications' => ['recorded_by'],
        'skill_assessments' => ['assessed_by'],
        'activities' => ['recorded_by'],
    ];

    public const REFUSAL = 'لا يمكن حذف هذا الحساب لأن له سجلات محفوظة ستُحذف معه — أوقف الحساب بدلاً من حذفه';

    public static function exists(User $user): bool
    {
        foreach (self::RECORDS as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->where($column, $user->getKey())->exists()) {
                    return true;
                }
            }
        }

        return false;
    }
}
