<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBranchRequest;
use App\Http\Requests\UpdateBranchRequest;
use App\Models\Branch;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function index()
    {
        $branches = Branch::where('tenant_id', $this->context->tenantId())
            ->withCount(['classrooms', 'children as active_children_count' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get();

        return view('admin.branches.index', ['branches' => $branches]);
    }

    public function store(StoreBranchRequest $request)
    {
        $validated = $request->validated();
        $validated['tenant_id'] = $this->context->tenantId();

        $branch = Branch::create($validated);

        return redirect()->route('admin.branches.index')
            ->with('success', 'تم إنشاء فرع «' . $branch->name . '»');
    }

    public function update(UpdateBranchRequest $request, Branch $branch)
    {
        $this->assertOwn($branch);

        $branch->update($request->validated());

        return redirect()->route('admin.branches.index')
            ->with('success', 'تم تحديث فرع «' . $branch->name . '»');
    }

    public function destroy(Branch $branch)
    {
        $this->assertOwn($branch);

        $name = $branch->name;
        if ($branch->children()->exists()) {
            return redirect()->route('admin.branches.index')
                ->with('error', 'لا يمكن حذف فرع به أطفال مسجلون — انقلهم إلى فرع آخر أو أوقف الفرع');
        }

        $branch->delete();

        return redirect()->route('admin.branches.index')
            ->with('success', 'تم حذف فرع «' . $name . '»');
    }

    /** A branch is reached by id alone, and branches are not tenant-scoped: another nursery's must look absent. */
    private function assertOwn(Branch $branch): void
    {
        abort_unless((int) $branch->tenant_id === $this->context->tenantId(), 404);
    }
}
