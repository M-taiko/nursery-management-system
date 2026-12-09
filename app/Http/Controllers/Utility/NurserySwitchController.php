<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Choosing the nursery to work in: the picker after login, and the switcher in the user menu. */
class NurserySwitchController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function select()
    {
        $user = request()->user();

        return view('auth.select-nursery', [
            'nurseries' => $this->context->nurseryOptions($user),
            'roleNames' => $user->is_super_admin ? collect() : $this->rolesOf($user),
            'currentId' => $this->context->tenantId(),
        ]);
    }

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate(['nursery_id' => ['nullable', 'integer']]);

        // Only the platform owner may step out of every nursery.
        if ($validated['nursery_id'] === null) {
            abort_unless($request->user()->is_super_admin, 403);

            $request->session()->forget(['tenant_id', 'branch_id']);
            $request->session()->put('outside_nursery', true);

            return redirect()->route('dashboard')->with('success', 'أنت الآن خارج الحضانات');
        }

        $nursery = Tenant::find($validated['nursery_id']);
        $mayEnter = $nursery !== null && $nursery->is_active
            && ($request->user()->is_super_admin || app(NurseryMembership::class)->belongs($request->user(), $nursery->id));

        abort_unless($mayEnter, 403);

        $request->session()->put('tenant_id', $nursery->id);
        $request->session()->forget(['branch_id', 'outside_nursery']);

        return redirect()->route('dashboard')->with('success', 'أنت الآن في ' . $nursery->name);
    }

    /** @return array<int, string> nursery id => the account's role there */
    private function rolesOf($user): array
    {
        $roles = [];

        foreach ($this->context->nurseryOptions($user) as $nursery) {
            $roles[$nursery->id] = app(NurseryMembership::class)->roleIn($user, $nursery->id) ?? '';
        }

        return $roles;
    }
}
