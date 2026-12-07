<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceActionRequest;
use App\Http\Requests\KioskRequest;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    /** Day sheet: every active child with today's attendance state. */
    public function index(Request $request)
    {
        return view('admin.attendance.index', $this->attendanceService->daySnapshot());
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

    /** QR kiosk: type or scan a child's pickup code. */
    public function kiosk()
    {
        return view('admin.attendance.kiosk');
    }

    public function kioskAction(KioskRequest $request)
    {
        $child = $this->attendanceService->lookupByCode($request->string('code')->toString());

        if ($child === null) {
            return back()->with('error', 'رمز غير صحيح — تأكد من الرمز المطبوع على بطاقة الطفل');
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
            return back()->with('error', "{$child->name} منصرف بالفعل اليوم");
        }

        return back()->with('success', $message)->withInput(['child_name' => $child->name]);
    }
}
