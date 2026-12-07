<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\DailyCareLog;
use Illuminate\Http\Request;

class CareController extends Controller
{
    /** Read-only overview of the day's care logs (meals, naps) — teachers record them. */
    public function index(Request $request)
    {
        $validated = $request->validate(['date' => 'nullable|date']);
        $date = $validated['date'] ?? now()->toDateString();

        $logs = DailyCareLog::whereDate('care_date', $date)
            ->with(['child.classroom', 'recorder'])
            ->orderBy('child_id')
            ->get();

        $activeChildren = Child::active()->count();

        return view('admin.care.index', [
            'logs' => $logs,
            'date' => $date,
            'logged' => $logs->count(),
            'expected' => $activeChildren,
        ]);
    }
}
