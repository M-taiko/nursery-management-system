<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\Classroom;
use App\Models\Subject;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $activities = Activity::query()
            ->with(['classroom.stage', 'subject', 'recorder'])
            ->when($request->input('classroom_id'), fn ($q, $classroomId) => $q->where('classroom_id', $classroomId))
            ->when($request->input('from'), fn ($q, $from) => $q->whereDate('activity_date', '>=', $from))
            ->when($request->input('to'), fn ($q, $to) => $q->whereDate('activity_date', '<=', $to))
            ->when($request->input('search'), fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->orderByDesc('activity_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.activities.index', [
            'activities' => $activities,
            'classrooms' => Classroom::where('is_active', true)->with('stage')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.activities.create', $this->formContext());
    }

    public function store(StoreActivityRequest $request)
    {
        $activity = Activity::create([
            ...$request->validated(),
            'recorded_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.activities.index')
            ->with('success', 'تم تسجيل نشاط «' . $activity->title . '»');
    }

    public function edit(Activity $activity)
    {
        return view('admin.activities.edit', ['activity' => $activity] + $this->formContext());
    }

    public function update(UpdateActivityRequest $request, Activity $activity)
    {
        $activity->update($request->validated());

        return redirect()->route('admin.activities.index')
            ->with('success', 'تم تحديث نشاط «' . $activity->title . '»');
    }

    public function destroy(Activity $activity)
    {
        $title = $activity->title;
        $activity->delete();

        return redirect()->route('admin.activities.index')
            ->with('success', 'تم حذف نشاط «' . $title . '»');
    }

    private function formContext(): array
    {
        return [
            'classrooms' => Classroom::where('is_active', true)->with('stage')->orderBy('name')->get(),
            'subjects' => Subject::active()->orderBy('name')->get(),
        ];
    }
}
