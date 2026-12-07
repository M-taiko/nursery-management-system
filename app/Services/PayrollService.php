<?php

namespace App\Services;

use App\Models\PayrollPayment;
use App\Models\Penalty;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Carbon;

class PayrollService
{
    public function __construct(private TenantContext $context) {}

    /**
     * Drafts payroll for a period (YYYY-MM): base salary plus bonuses, minus
     * penalties recorded in the month and unpaid-absence days.
     */
    public function generateForPeriod(string $period): int
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $workdays = $monthStart->diffInWeekdays($monthEnd) ?: 1;

        $count = 0;

        User::query()
            ->whereNotNull('base_salary')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('is_super_admin')->orWhere('is_super_admin', false))
            ->get()
            ->each(function (User $user) use ($period, $monthStart, $monthEnd, $workdays, &$count) {
                if (PayrollPayment::period($period)->where('user_id', $user->id)->exists()) {
                    return;
                }

                $penalties = (float) Penalty::where('user_id', $user->id)
                    ->whereBetween('penalty_date', [$monthStart, $monthEnd])
                    ->sum('amount');

                $unpaidDays = $user->leaves()
                    ->where('type', 'unpaid')
                    ->where('status', 'approved')
                    ->whereBetween('start_date', [$monthStart, $monthEnd])
                    ->get()
                    ->sum('days');

                $daily = (float) $user->base_salary / $workdays;
                $absenceDeduction = round($daily * $unpaidDays, 2);

                $net = round((float) $user->base_salary - $penalties - $absenceDeduction, 2);

                PayrollPayment::create([
                    'user_id' => $user->id,
                    'period' => $period,
                    'base_salary' => $user->base_salary,
                    'penalties' => $penalties,
                    'absence_deduction' => $absenceDeduction,
                    'net_salary' => max(0, $net),
                    'status' => 'draft',
                ]);

                $count++;
            });

        return $count;
    }
}
