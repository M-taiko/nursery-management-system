<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Child;
use Illuminate\Http\Request;

/** The teacher pages list only the children of the user's own classrooms; what they submit is held to the same list. */
trait FindsOwnChildren
{
    private function ownChild(Request $request, int|string $childId): Child
    {
        return Child::whereIn('classroom_id', $request->user()->teacherClassrooms()->pluck('classrooms.id'))->findOrFail($childId);
    }
}
