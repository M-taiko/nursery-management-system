<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Classroom;
use App\Models\Stage;
use App\Rules\InNursery;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function index()
    {
        $classrooms = Classroom::with('stage')
            ->withCount('children')
            ->paginate(15);

        return view('admin.classrooms.index', compact('classrooms'));
    }

    public function create()
    {
        $stages = Stage::where('is_active', true)->get();
        return view('admin.classrooms.create', compact('stages') + $this->branchContext());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'stage_id' => ['required', new InNursery(Stage::class)],
            'capacity' => 'required|integer|min:1|max:50',
            'is_active' => 'boolean',
            'branch_id' => ['nullable', new InNursery(Branch::class)],
        ]);

        Classroom::create(['is_active' => $request->boolean('is_active', true)] + $validated + ['branch_id' => $this->context->branchId()]);

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'تم إضافة الفصل بنجاح');
    }

    public function edit(Classroom $classroom)
    {
        // The classroom's own stage stays selectable even after it was deactivated.
        $stages = Stage::where('is_active', true)->orWhere('id', $classroom->stage_id)->get();
        return view('admin.classrooms.edit', compact('classroom', 'stages') + $this->branchContext());
    }

    public function update(Request $request, Classroom $classroom)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'stage_id' => ['required', new InNursery(Stage::class)],
            'capacity' => 'required|integer|min:1|max:50',
            'is_active' => 'boolean',
            'branch_id' => ['nullable', new InNursery(Branch::class)],
        ]);

        DB::transaction(function () use ($classroom, $validated) {
            $classroom->update($validated);

            // The children sit where their classroom does.
            if ($classroom->branch_id !== null && $classroom->wasChanged('branch_id')) {
                $classroom->children()->withoutGlobalScope('branch')->get()->each->save();
            }
        });

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'تم تحديث الفصل بنجاح');
    }

    public function destroy(Classroom $classroom)
    {
        if ($classroom->children()->exists()) {
            return redirect()->route('admin.classrooms.index')->with('error', 'لا يمكن حذف الفصل وبه أطفال مسجلون — انقلهم أولاً');
        }

        $classroom->delete();

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'تم حذف الفصل بنجاح');
    }

    /** The branches the classroom may be placed in; an account pinned to one branch has nothing to choose. */
    private function branchContext(): array
    {
        return [
            'branches' => collect($this->context->branchesFor(request()->user()))->pluck('name', 'id')->all(),
            'currentBranchId' => $this->context->branchId(),
        ];
    }
}
