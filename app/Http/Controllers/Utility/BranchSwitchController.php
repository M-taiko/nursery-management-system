<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate(['branch_id' => 'nullable|integer']);

        // branchesFor() returns a plain array, so it is wrapped before collection calls.
        $branches = collect(app(TenantContext::class)->branchesFor($request->user()));

        if ($validated['branch_id'] === null || $validated['branch_id'] === '') {
            $request->session()->forget('branch_id');

            return back()->with('success', 'تم عرض جميع الفروع');
        }

        abort_unless($branches->contains('id', (int) $validated['branch_id']), 403);

        $request->session()->put('branch_id', (int) $validated['branch_id']);

        return back()->with('success', 'تم التبديل إلى ' . $branches->firstWhere('id', (int) $validated['branch_id'])->name);
    }
}
