<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Concerns\FindsOwnChildren;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceActionRequest;
use App\Models\Child;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class TeacherAttendanceController extends Controller
{
    use FindsOwnChildren;

    public function __construct(private AttendanceService $attendanceService) {}

    /** Today's attendance board for my classrooms. */
    public function index(Request $request)
    {
        $classroomIds = $request->user()->teacherClassrooms()->distinct()->pluck('classrooms.id');

        $children = Child::active()
            ->whereIn('classroom_id', $classroomIds)
            ->with(['classroom', 'todayAttendance'])
            ->orderBy('name')
            ->get();

        $attendances = $children->map->todayAttendance->filter();

        return view('teacher.attendance.index', [
            'children' => $children,
            'rows' => $request->filled('search')
                ? $children->whereIn('id', Child::active()->byNameOrCode($request->string('search')->toString())->pluck('id'))
                : $children,
            'present' => $attendances->whereIn('status', ['present', 'late'])->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'inside' => $attendances->filter(fn ($a) => $a->is_currently_in)->count(),
            'not_recorded' => $children->count() - $attendances->count(),
        ]);
    }

    public function checkIn(AttendanceActionRequest $request)
    {
        $validated = $request->validated();
        $child = $this->ownChild($request, $validated['child_id'] ?? abort(422));

        $this->attendanceService->checkIn($child, 'manual', $request->user()->id);

        return back()->with('success', 'تم تسجيل حضور ' . $child->name);
    }

    public function checkOut(AttendanceActionRequest $request)
    {
        $validated = $request->validated();
        $child = $this->ownChild($request, $validated['child_id'] ?? abort(422));

        try {
            $this->attendanceService->checkOut($child, $validated['released_to'] ?? null, null, $request->user()->id);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->with('error', $e->getMessage() ?: 'لا يمكن تسجيل الخروج الآن');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', 'لم يُسجل دخول الطفل اليوم');
        }

        return back()->with('success', 'تم تسجيل خروج ' . $child->name);
    }

    public function mark(AttendanceActionRequest $request)
    {
        $validated = $request->validated();
        $child = $this->ownChild($request, $validated['child_id'] ?? abort(422));

        $this->attendanceService->markStatus($child, $validated['status'], $validated['notes'] ?? null, $request->user()->id);

        return back()->with('success', 'تم تحديث حالة ' . $child->name);
    }
}
