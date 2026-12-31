<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Child;
use Illuminate\Http\Request;

class TeacherChildController extends Controller
{
    /** The children in my classrooms. */
    public function index(Request $request)
    {
        $classroomIds = $request->user()->teacherClassrooms()->distinct()->pluck('classrooms.id');

        $children = Child::active()
            ->whereIn('classroom_id', $classroomIds)
            ->with(['classroom.stage', 'todayAttendance'])
            ->search($request->input('search'))
            ->orderBy('name')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('teacher.children.index', ['children' => $children]);
    }
}
