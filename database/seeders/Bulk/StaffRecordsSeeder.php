<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;

/** The branch's staff records: who came to work, who asked for leave, and who was fined. */
final class StaffRecordsSeeder extends BulkTableSeeder
{
    private const ATTENDANCE_WEEKS = 12;

    private const LEAVES_PER_BRANCH = 6;

    private const PENALTIES_PER_BRANCH = 5;

    private const LEAVE_REASONS = [
        'annual' => 'إجازة سنوية مخططة',
        'sick' => 'إجازة مرضية بتقرير طبي',
        'unpaid' => 'ظروف عائلية تستوجب السفر',
        'emergency' => 'حالة طارئة بالمنزل',
        'maternity' => 'إجازة أمومة',
    ];

    private const PENALTY_REASONS = [
        ['التأخر عن موعد العمل ثلاث مرات في الشهر', 'بعد توجيهين شفهيين'],
        ['استخدام الهاتف أثناء الحصة', 'خطر أول — التكرار يعني خصماً مضاعفاً'],
        ['الغياب دون إبلاغ الإدارة', null],
        ['عدم تسجيل تقييم اليوم', 'ذُكّرت بخطوة التسجيل في نهاية اليوم'],
        ['إهمال نظافة الفصل بعد الانصراف', null],
    ];

    /** @var array<int, array{start: Carbon, end: Carbon}> user id => approved leave days */
    private array $approvedLeaves = [];

    public function seed(SeededBranch $branch): void
    {
        $this->approvedLeaves = [];

        $this->seedLeaves($branch);
        $this->seedAttendance($branch);
        $this->seedPenalties($branch);
    }

    private function seedLeaves(SeededBranch $branch): void
    {
        $id = $this->nextId('leaves');
        $staff = $this->staffOf($branch);
        $rows = [];

        for ($n = 0; $n < self::LEAVES_PER_BRANCH; $n++) {
            $member = $staff[$n % count($staff)];
            $status = Lottery::pick(['pending', 'pending', 'approved', 'approved', 'approved', 'rejected']);
            $type = Lottery::pick(array_keys(self::LEAVE_REASONS));
            $days = Lottery::int(1, $type === 'maternity' ? 10 : 5);

            // A pending request looks ahead; a decided one is already behind the staff member.
            $start = $status === 'pending'
                ? Lottery::dayBetween(now()->addDays(5), now()->addDays(30))
                : Lottery::dayBetween(now()->subMonths(3), now()->subDays(3));

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'user_id' => $member->id,
                'type' => $type,
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addDays($days - 1)->toDateString(),
                'status' => $status,
                'reason' => self::LEAVE_REASONS[$type].($status === 'rejected' ? ' — في أسبوع الاختبارات' : ''),
                'decided_by' => $status === 'pending' ? null : $this->nursery->adminId,
                'decided_at' => $status === 'pending' ? null : $start->copy()->subDay()->setTime(11, 0),
                'deleted_at' => $n === 0 ? now()->subDays(10) : null,
            ], $start->copy()->subDays(4)->setTime(10, 0));

            if ($status === 'approved') {
                $this->approvedLeaves[$member->id] = ['start' => $start, 'end' => $start->copy()->addDays($days - 1)];
            }
        }

        $this->insert('leaves', $rows);
    }

    private function seedAttendance(SeededBranch $branch): void
    {
        $id = $this->nextId('staff_attendances');
        $rows = [];

        foreach ($this->staffOf($branch) as $member) {
            foreach (Lottery::weekdays(now()->subWeeks(self::ATTENDANCE_WEEKS), now()) as $day) {
                if ($day->lt($member->hiredAt->startOfDay())) {
                    continue;
                }

                $leave = $this->approvedLeaves[$member->id] ?? null;
                $onLeave = $leave !== null && $day->between($leave['start'], $leave['end']);

                $status = match (true) {
                    $onLeave => 'leave',
                    in_array($day->toDateString(), $branch->holidays, true) => 'holiday',
                    default => match (Lottery::int(1, 100)) {
                        97, 98, 99 => 'absent',
                        91, 92, 93, 94, 95, 96 => 'late',
                        default => 'present',
                    },
                };
                $inside = in_array($status, ['present', 'late'], true);
                $today = $day->isToday();

                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'branch_id' => $branch->id(),
                    'user_id' => $member->id,
                    'attendance_date' => $day->toDateString(),
                    'status' => $status,
                    'check_in_at' => $inside ? $day->copy()->setTime(7, 35 + Lottery::int(0, 20) + ($status === 'late' ? 30 : 0)) : null,
                    'check_out_at' => $inside && ! $today ? $day->copy()->setTime(15, Lottery::int(0, 45)) : null,
                    'notes' => match ($status) {
                        'late' => Lottery::percent(50) ? 'تأخر بسبب الازدحام المروري' : null,
                        'absent' => 'أبلغ الإدارة قبل الساعة السابعة',
                        'leave' => 'إجازة معتمدة',
                        'holiday' => 'الروضة مغلقة اليوم',
                        default => null,
                    },
                ], $day->copy()->setTime(7, 30));
            }
        }

        $this->insert('staff_attendances', $rows);
    }

    private function seedPenalties(SeededBranch $branch): void
    {
        $id = $this->nextId('penalties');
        $staff = $this->staffOf($branch);
        $rows = [];

        for ($n = 0; $n < self::PENALTIES_PER_BRANCH; $n++) {
            $member = $staff[($n + 2) % count($staff)];
            [$reason, $note] = Lottery::pick(self::PENALTY_REASONS);
            $day = Lottery::dayBetween(now()->subDays(60), now());

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'user_id' => $member->id,
                'penalty_date' => $day->toDateString(),
                'reason' => $reason,
                'amount' => Lottery::money(100, 500),
                'notes' => $note,
                'recorded_by' => $this->nursery->adminId,
                'deleted_at' => $n === 0 ? $day->copy()->addDays(8) : null,
            ], $day->copy()->setTime(16, 0));
        }

        $this->insert('penalties', $rows);
    }

    /** @return array<int, SeededStaff> */
    private function staffOf(SeededBranch $branch): array
    {
        return array_values(array_filter($branch->staff, fn (SeededStaff $member) => $member->stillWorking));
    }
}
