<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityRequest;
use App\Models\Activity;
use App\Models\Classroom;
use App\Models\Subject;
use Illuminate\Http\Request;

class TeacherActivityController extends Controller
{
    /** Activities across my classrooms + the quick record form. */
    public function index(Request $request)
    {
        $classroomIds = $request->user()->teacherClassrooms()->distinct()->pluck('classrooms.id');

        $activities = Activity::whereIn('classroom_id', $classroomIds)
            ->with(['classroom', 'subject', 'recorder'])
            ->latest('activity_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('teacher.activities.index', [
            'activities' => $activities,
            'classrooms' => Classroom::whereIn('id', $classroomIds)->orderBy('name')->get(),
            'subjects' => Subject::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreActivityRequest $request)
    {
        abort_unless($request->user()->teacherClassrooms()->whereKey($request->validated('classroom_id'))->exists(), 404);

        $activity = Activity::create([
            ...$request->validated(),
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'تم تسجيل نشاط «' . $activity->title . '»');
    }
}
