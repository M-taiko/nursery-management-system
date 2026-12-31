<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DecideLeaveRequest;
use App\Models\Leave;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate(['status' => 'nullable|in:pending,approved,rejected']);
        $status = $validated['status'] ?? 'pending';

        $leaves = Leave::query()
            ->with(['user.roles', 'decider'])
            ->when($status, fn ($q, $value) => $q->where('status', $value))
            ->orderByDesc('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.leaves.index', [
            'leaves' => $leaves,
            'status' => $status,
        ]);
    }

    public function decide(DecideLeaveRequest $request, Leave $leave)
    {
        $validated = $request->validated();

        $leave->update([
            'status' => $validated['decision'],
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        $message = $validated['decision'] === 'approved'
            ? 'تم اعتماد إجازة ' . $leave->user?->name
            : 'تم رفض إجازة ' . $leave->user?->name;

        return redirect()->route('admin.leaves.index', ['status' => $leave->status])
            ->with('success', $message);
    }
}
