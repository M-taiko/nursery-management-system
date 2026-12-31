<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Concerns\FindsOwnChildren;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCareLogRequest;
use App\Models\Child;
use App\Models\DailyCareLog;
use Illuminate\Http\Request;

class CareLogController extends Controller
{
    use FindsOwnChildren;

    /** Today's care sheet for my classrooms + the record form. */
    public function index(Request $request)
    {
        $classroomIds = $request->user()->teacherClassrooms()->distinct()->pluck('classrooms.id');

        $children = Child::active()
            ->whereIn('classroom_id', $classroomIds)
            ->with(['classroom', 'todayCareLog'])
            ->orderBy('name')
            ->get();

        return view('teacher.care.index', [
            'children' => $children,
            'logged' => $children->filter(fn ($child) => $child->todayCareLog->isNotEmpty())->count(),
        ]);
    }

    public function store(StoreCareLogRequest $request)
    {
        $validated = $request->validated();
        $child = $this->ownChild($request, $validated['child_id']);

        // Matched by date: an equality on the Y-m-d string never hits SQLite's
        // "Y-m-d 00:00:00" value and would insert a duplicate for the same day.
        $log = DailyCareLog::where('child_id', $validated['child_id'])
            ->whereDate('care_date', $validated['care_date'])
            ->first()
            ?? new DailyCareLog(['child_id' => $validated['child_id'], 'care_date' => $validated['care_date']]);

        $log->fill(
            [
                'breakfast' => $validated['breakfast'] ?? false,
                'breakfast_rating' => $validated['breakfast'] ? ($validated['breakfast_rating'] ?? 'some') : null,
                'lunch' => $validated['lunch'] ?? false,
                'lunch_rating' => $validated['lunch'] ? ($validated['lunch_rating'] ?? 'some') : null,
                'snack' => $validated['snack'] ?? false,
                'snack_rating' => $validated['snack'] ? ($validated['snack_rating'] ?? 'some') : null,
                'nap_start' => $validated['nap_start'] ?? null,
                'nap_end' => $validated['nap_end'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => $request->user()->id,
            ]
        )->save();

        return back()->with('success', 'تم حفظ سجل رعاية ' . $child->name);
    }
}
