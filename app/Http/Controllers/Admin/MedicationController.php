<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMedicationRequest;
use App\Http\Requests\UpdateMedicationRequest;
use App\Models\Child;
use App\Models\Medication;
use Illuminate\Http\Request;

class MedicationController extends Controller
{
    public function index(Request $request)
    {
        $medications = Medication::query()
            ->with(['child.classroom', 'recorder'])
            ->when($request->input('child_id'), fn ($q, $childId) => $q->where('child_id', $childId))
            ->when($request->boolean('active_only'), fn ($q) => $q->active())
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.medications.index', [
            'medications' => $medications,
            'children' => Child::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreMedicationRequest $request)
    {
        $validated = $request->validated();

        $medication = Medication::create([
            ...$validated,
            'recorded_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.medications.index')
            ->with('success', 'تم إضافة دواء ' . $medication->name . ' لـ ' . $medication->child?->name);
    }

    public function update(UpdateMedicationRequest $request, Medication $medication)
    {
        $validated = $request->validated();

        $medication->update($validated);

        return redirect()->route('admin.medications.index')
            ->with('success', 'تم تحديث دواء ' . $medication->name);
    }

    public function destroy(Medication $medication)
    {
        $name = $medication->name;
        $medication->delete();

        return redirect()->route('admin.medications.index')
            ->with('success', 'تم حذف دواء ' . $name);
    }
}
