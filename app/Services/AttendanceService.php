<?php

namespace App\Services;

use App\Models\Child;
use App\Models\ChildAttendance;
use App\Notifications\ChildAttendanceNotification;
use App\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(private TenantContext $context) {}

    public function daySnapshot(?\Illuminate\Support\Carbon $date = null): array
    {
        $date ??= today();

        $children = Child::active()
            ->with(['classroom.stage', 'todayAttendance', 'authorizedPickups'])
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

    public function search(string $term): Collection
    {
        return Child::active()
            ->byNameOrCode($term)
            ->with(['classroom.stage', 'todayAttendance'])
            ->orderBy('name')
            ->take(20)
            ->get();
    }

    public function checkIn(Child $child, string $method = 'manual', int $recorderId = null): ChildAttendance
    {
        $attendance = $this->todayRow($child);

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
        $attendance = $this->todayRow($child);

        $attendance->fill([
            'status' => $status,
            'notes' => $notes,
            'recorded_by' => $recorderId,
        ]);

        // The times must agree with the status: a non-attendance status drops
        // them, a corrected presence without them gets the current time.
        if (in_array($status, ['absent', 'excused', 'holiday'], strict: true)) {
            $attendance->fill(['check_in_at' => null, 'check_out_at' => null, 'released_to' => null]);
        } elseif ($attendance->check_in_at === null && in_array($status, ['present', 'late'], strict: true)) {
            $attendance->fill(['check_in_at' => now(), 'method' => 'manual']);
        }

        $attendance->save();

        return $attendance;
    }

    /**
     * Today's row for a child, or a fresh one. Compared by date, not by an
     * equality on the Y-m-d string: SQLite stores "Y-m-d 00:00:00" and would
     * never match, inserting a duplicate against the (child, date) unique key.
     */
    private function todayRow(Child $child): ChildAttendance
    {
        return ChildAttendance::where('child_id', $child->id)
            ->whereDate('attendance_date', today())
            ->first()
            ?? new ChildAttendance(['child_id' => $child->id, 'attendance_date' => today()->toDateString()]);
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
