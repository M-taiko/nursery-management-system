<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceActionRequest;
use App\Http\Requests\KioskRequest;
use App\Models\Child;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    /** Day sheet: every active child with today's attendance state. */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->toString();
        $snapshot = $this->attendanceService->daySnapshot();

        return view('admin.attendance.index', [
            ...$snapshot,
            'rows' => $search === ''
                ? $snapshot['children']
                : $snapshot['children']->whereIn('id', Child::active()->byNameOrCode($search)->pluck('id')),
        ]);
    }

    public function checkIn(AttendanceActionRequest $request)
    {
        $child = $this->attendanceService->lookupByCode($request->string('code')->toString())
            ?? \App\Models\Child::active()->findOrFail($request->input('child_id'));

        $this->attendanceService->checkIn($child, 'manual', $request->user()->id);

        return back()->with('success', "تم تسجيل حضور {$child->name}");
    }

    public function checkOut(AttendanceActionRequest $request)
    {
        $child = \App\Models\Child::active()->findOrFail($request->input('child_id'));

        $this->attendanceService->checkOut(
            $child,
            $request->input('released_to'),
            $request->input('authorized_pickup_id') ?: null,
            $request->user()->id
        );

        return back()->with('success', "تم تسجيل انصراف {$child->name}");
    }

    public function mark(AttendanceActionRequest $request)
    {
        $child = \App\Models\Child::active()->findOrFail($request->input('child_id'));

        $this->attendanceService->markStatus(
            $child,
            $request->string('status')->toString(),
            $request->input('notes'),
            $request->user()->id
        );

        return back()->with('success', "تم تحديث حالة {$child->name}");
    }

    public function kiosk(Request $request)
    {
        $search = $request->string('search')->trim()->toString();

        return view('admin.attendance.kiosk', [
            'search' => $search,
            'matches' => $search === '' ? null : $this->attendanceService->search($search),
        ]);
    }

    public function kioskAction(KioskRequest $request)
    {
        $typed = $request->string('code')->trim()->toString();
        $child = $request->filled('child_id')
            ? Child::active()->with(['parent', 'todayAttendance'])->findOrFail($request->input('child_id'))
            : $this->attendanceService->lookupByCode($typed);

        if ($child === null) {
            return redirect()->route('admin.attendance.kiosk', ['search' => $typed]);
        }

        $attendance = $child->todayAttendance;

        if ($attendance === null || $attendance->check_in_at === null) {
            $this->attendanceService->checkIn($child, 'qr', $request->user()->id);
            $message = "تم تسجيل حضور {$child->name}";
        } elseif ($attendance->check_out_at === null) {
            $releasedTo = $request->input('released_to') ?: $child->parent?->name;
            $this->attendanceService->checkOut($child, $releasedTo, null, $request->user()->id);
            $message = "تم تسجيل انصراف {$child->name}";
        } else {
            return redirect()->route('admin.attendance.kiosk')->with('error', __('attendance.already_left_today', ['name' => $child->name]));
        }

        return redirect()->route('admin.attendance.kiosk')->with('success', $message);
    }
}
