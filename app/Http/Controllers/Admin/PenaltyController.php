<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePenaltyRequest;
use App\Models\Penalty;
use App\Models\User;
use Illuminate\Http\Request;

class PenaltyController extends Controller
{
    public function index(Request $request)
    {
        $penalties = Penalty::query()
            ->with(['user.roles', 'recorder'])
            ->when($request->input('user_id'), fn ($q, $userId) => $q->where('user_id', $userId))
            ->orderByDesc('penalty_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.penalties.index', [
            'penalties' => $penalties,
            'staff' => $this->staffOptions(),
        ]);
    }

    public function create()
    {
        return view('admin.penalties.create', [
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(StorePenaltyRequest $request)
    {
        $validated = $request->validated();

        $penalty = Penalty::create([
            ...$validated,
            'recorded_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.penalties.index')
            ->with('success', 'تم تسجيل خصم على ' . $penalty->user?->name . ' — يُخصم في مسير ' . $penalty->penalty_date->format('Y-m'));
    }

    public function destroy(Penalty $penalty)
    {
        $name = $penalty->user?->name;
        $penalty->delete();

        return redirect()->route('admin.penalties.index')
            ->with('success', 'تم حذف خصم ' . $name);
    }

    private function staffOptions()
    {
        return User::query()
            ->whereNotNull('base_salary')
            ->where(fn ($q) => $q->whereNull('is_super_admin')->orWhere('is_super_admin', false))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Parent'))
            ->orderBy('name')
            ->get();
    }
}
