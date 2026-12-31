<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIncidentRequest;
use App\Models\Child;
use App\Models\Incident;
use App\Notifications\IncidentRecordedNotification;
use Illuminate\Http\Request;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        $incidents = Incident::query()
            ->with(['child.classroom', 'recorder'])
            ->when($request->input('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->input('severity'), fn ($q, $severity) => $q->where('severity', $severity))
            ->when($request->input('from'), fn ($q, $from) => $q->whereDate('incident_date', '>=', $from))
            ->when($request->input('to'), fn ($q, $to) => $q->whereDate('incident_date', '<=', $to))
            ->orderByDesc('incident_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.incidents.index', ['incidents' => $incidents]);
    }

    public function create()
    {
        return view('admin.incidents.create', [
            'children' => Child::active()->with('classroom')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreIncidentRequest $request)
    {
        $validated = $request->validated();

        $incident = Incident::create([
            ...$validated,
            'recorded_by' => $request->user()->id,
        ]);

        if ($validated['parent_notified'] ?? false) {
            $incident->child?->parent?->notify(new IncidentRecordedNotification($incident));
        }

        return redirect()->route('admin.incidents.index')
            ->with('success', 'تم تسجيل الحادث الخاص بـ ' . $incident->child?->name);
    }

    public function destroy(Incident $incident)
    {
        $name = $incident->child?->name;
        $incident->delete();

        return redirect()->route('admin.incidents.index')
            ->with('success', 'تم حذف حادث ' . $name);
    }
}
