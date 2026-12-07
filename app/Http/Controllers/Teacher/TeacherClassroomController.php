<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\User;
use Illuminate\Http\Request;

class TeacherClassroomController extends Controller
{
    /** My classrooms: the ones I teach in, with today's headcount. */
    public function index(Request $request)
    {
        $classrooms = $request->user()->teacherClassrooms()
            ->distinct()
            ->with('stage')
            ->withCount([
                'children as children_count' => fn ($q) => $q->where('status', 'active'),
                'children as present_count' => fn ($q) => $q->where('status', 'active')
                    ->whereHas('todayAttendance', fn ($a) => $a->whereIn('status', ['present', 'late'])),
            ])
            ->orderBy('name')
            ->get();

        return view('teacher.classrooms.index', ['classrooms' => $classrooms]);
    }
}
