<?php

namespace App\Services;

use App\Models\Child;
use App\Models\ChildAttendance;
use App\Notifications\ChildAttendanceNotification;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(private TenantContext $context) {}

    public function daySnapshot(?\Illuminate\Support\Carbon $date = null): array
    {
        $date ??= today();

        $children = Child::active()
            ->with(['classroom.stage', 'todayAttendance'])
            ->orderBy('name')
            ->get();

        $attendances = $children->map->todayAttendance->filter();

        return [
            'date' => $date,
            'children' => $children,
            'present' => $attendances->whereIn('status', ['present', 'late'])->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'inside' => $attendances->filter(fn ($a) => $a->is_currently_in)->count(),
            'not_recorded' => $children->count() - $attendances->count(),
        ];
    }

    public function checkIn(Child $child, string $method = 'manual', int $recorderId = null): ChildAttendance
    {
        $attendance = ChildAttendance::firstOrNew([
            'child_id' => $child->id,
            'attendance_date' => today()->toDateString(),
        ]);

        if ($attendance->exists && $attendance->check_in_at !== null) {
            return $attendance;
        }

        $attendance->fill([
            'status' => now()->format('H:i') > '09:15' ? 'late' : 'present',
            'check_in_at' => now(),
            'method' => $method,
            'recorded_by' => $recorderId,
        ]);
        $attendance->save();

        $child->parent?->notify(new ChildAttendanceNotification($attendance, 'in'));

        return $attendance;
    }

    public function checkOut(Child $child, ?string $releasedTo = null, ?int $authorizedPickupId = null, int $recorderId = null): ChildAttendance
    {
        $attendance = ChildAttendance::where('child_id', $child->id)
            ->whereDate('attendance_date', today())
            ->firstOrFail();

        abort_if($attendance->check_out_at !== null, 422, __('attendance.already_checked_out'));

        $attendance->update([
            'check_out_at' => now(),
            'released_to' => $releasedTo ?? $child->parent?->name,
            'authorized_pickup_id' => $authorizedPickupId,
            'recorded_by' => $recorderId,
        ]);

        $child->parent?->notify(new ChildAttendanceNotification($attendance, 'out'));

        return $attendance;
    }

    public function markStatus(Child $child, string $status, ?string $notes = null, int $recorderId = null): ChildAttendance
    {
        $attendance = ChildAttendance::firstOrNew([
            'child_id' => $child->id,
            'attendance_date' => today()->toDateString(),
        ]);

        $attendance->fill([
            'status' => $status,
            'notes' => $notes,
            'recorded_by' => $recorderId,
        ]);
        $attendance->save();

        return $attendance;
    }

    /** QR kiosk lookup: pickup code → child with today's state and pickup list. */
    public function lookupByCode(string $code): ?Child
    {
        return Child::active()
            ->with(['classroom.stage', 'authorizedPickups', 'todayAttendance'])
            ->where('pickup_code', strtoupper(trim($code)))
            ->first();
    }

    public function monthlyRates(int $branchId, int $year, int $month): array
    {
        $rows = ChildAttendance::where('branch_id', $branchId)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'present' => (int) ($rows['present'] ?? 0) + (int) ($rows['late'] ?? 0),
            'absent' => (int) ($rows['absent'] ?? 0),
            'excused' => (int) ($rows['excused'] ?? 0),
        ];
    }
}
