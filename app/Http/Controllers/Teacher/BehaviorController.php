<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Concerns\FindsOwnChildren;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBehaviorRecordRequest;
use App\Models\BehaviorRecord;
use App\Models\Child;
use App\Notifications\NewBehaviorRecordNotification;
use Illuminate\Http\Request;

class BehaviorController extends Controller
{
    use FindsOwnChildren;

    public function index(Request $request)
    {
        $teacher = $request->user();
        $records = BehaviorRecord::with(['child', 'teacher'])
            ->where('teacher_id', $teacher->id)
            ->when($request->filled('child_id'), fn($q) => $q->where('child_id', $request->child_id))
            ->when($request->filled('type'), fn($q) => $q->where('type', $request->type))
            ->latest('record_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('teacher.behavior.index', compact('records'));
    }

    public function create(Request $request)
    {
        $teacher = $request->user();
        $classrooms = $teacher->teacherClassrooms()->distinct()->get();

        $children = collect();
        if ($request->filled('classroom_id')) {
            $children = Child::whereIn('classroom_id', $teacher->teacherClassrooms()->pluck('classrooms.id'))
                ->where('classroom_id', $request->classroom_id)
                ->where('status', 'active')
                ->get();
        }

        return view('teacher.behavior.create', compact('classrooms', 'children'));
    }

    public function store(StoreBehaviorRecordRequest $request)
    {
        $this->ownChild($request, $request->validated('child_id'));

        $record = BehaviorRecord::create(array_merge(
            $request->validated(),
            ['teacher_id' => $request->user()->id]
        ));

        $record->load('child.parent');
        $record->child->parent?->notify(new NewBehaviorRecordNotification($record));

        $record->update(['parent_notified' => $record->child->parent !== null]);

        return redirect()->route('teacher.behavior.index')
            ->with('success', 'تم تسجيل السلوك بنجاح');
    }

    public function edit(BehaviorRecord $behavior)
    {
        $this->authorize('update', $behavior);
        return view('teacher.behavior.edit', ['record' => $behavior]);
    }

    public function update(StoreBehaviorRecordRequest $request, BehaviorRecord $behavior)
    {
        $this->authorize('update', $behavior);
        // The edit form never re-sends the child; the request still requires one.
        $attributes = array_merge($request->validated(), ['child_id' => $behavior->child_id]);

        $behavior->update($attributes);

        return redirect()->route('teacher.behavior.index')
            ->with('success', 'تم تحديث السجل بنجاح');
    }
}
