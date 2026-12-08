<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarkStaffAttendanceRequest;
use App\Models\StaffAttendance;
use App\Models\User;
use Illuminate\Http\Request;

class StaffAttendanceController extends Controller
{
    /** Day board: every staff member with today's (or the chosen day's) record. */
    public function index(Request $request)
    {
        $validated = $request->validate(['date' => 'nullable|date']);
        $date = $validated['date'] ?? now()->toDateString();

        $staff = User::query()
            ->active()
            ->where(fn ($q) => $q->whereNull('is_super_admin')->orWhere('is_super_admin', false))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Parent'))
            ->with(['roles', 'branch', 'staffAttendances' => fn ($q) => $q->forDate($date)])
            ->orderBy('name')
            ->get();

        $records = $staff->flatMap->staffAttendances->keyBy->user_id;

        $summary = [
            'present' => $records->where('status', 'present')->count(),
            'late' => $records->where('status', 'late')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'unmarked' => $staff->count() - $records->count(),
        ];

        return view('admin.staff-attendance.index', [
            'staff' => $staff,
            'records' => $records,
            'date' => $date,
            'summary' => $summary,
        ]);
    }

    public function mark(MarkStaffAttendanceRequest $request)
    {
        $validated = $request->validated();

        // Matched by date: an equality on the Y-m-d string never hits SQLite's
        // "Y-m-d 00:00:00" value and would insert a duplicate for the same day.
        $record = StaffAttendance::where('user_id', $validated['user_id'])
            ->whereDate('attendance_date', $validated['date'])
            ->first()
            ?? new StaffAttendance(['user_id' => $validated['user_id'], 'attendance_date' => $validated['date']]);

        $record->fill(
            [
                'status' => $validated['status'],
                'check_in_at' => $validated['check_in_at'] ?? null,
                'check_out_at' => $validated['check_out_at'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]
        )->save();

        $name = User::find($validated['user_id'])?->name ?? '';

        return redirect()->route('admin.staff.attendance.index', ['date' => $validated['date']])
            ->with('success', 'تم تسجيل حضور ' . $name);
    }
}
