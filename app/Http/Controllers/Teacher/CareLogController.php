<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCareLogRequest;
use App\Models\Child;
use App\Models\DailyCareLog;
use Illuminate\Http\Request;

class CareLogController extends Controller
{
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

        DailyCareLog::updateOrCreate(
            [
                'child_id' => $validated['child_id'],
                'care_date' => $validated['care_date'],
            ],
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
        );

        $child = Child::find($validated['child_id']);

        return back()->with('success', 'تم حفظ سجل رعاية ' . ($child?->name ?? ''));
    }
}
