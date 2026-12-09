<?php

namespace App\Http\Controllers\Platform;

use App\Auditing\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNurseryUserRequest;
use App\Http\Requests\UpdateNurseryUserPasswordRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\AssignNurseryManager;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

/** The platform owner managing the members of one nursery. */
class NurseryUserController extends Controller
{
    public function __construct(private TenantContext $context, private NurseryMembership $membership) {}

    public function store(StoreNurseryUserRequest $request, Tenant $tenant)
    {
        $validated = $request->validated();

        // Created inside the nursery so the account is stamped as its own; an
        // existing account (from this or another nursery) only gains a role here.
        $member = User::allTenants()->find($validated['existing_user_id'] ?? 0)
            ?? $this->context->runFor($tenant, null, fn () => User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(),
                'is_active' => true,
                'tenant_id' => $tenant->id,
            ]));

        $this->membership->assign($member, $tenant->id, $validated['role']);

        if (! empty($validated['branch_id'])) {
            $member->update(['branch_id' => $validated['branch_id']]);
        }

        return redirect()->route('platform.nurseries.show', $tenant)
            ->with('success', 'تم إضافة ' . $member->name . ' إلى ' . $tenant->name);
    }

    public function makeManager(Tenant $tenant, string $user)
    {
        $member = $this->memberOf($tenant, $user);

        app(AssignNurseryManager::class)($tenant, $member);

        return redirect()->route('platform.nurseries.show', $tenant)
            ->with('success', 'أصبح ' . $member->name . ' مدير ' . $tenant->name);
    }

    public function removeMember(Tenant $tenant, string $user): RedirectResponse
    {
        $member = $this->memberOf($tenant, $user);

        // A nursery is never left without the manager its team signs in through.
        $roleNames = $tenant->memberRoleNames();
        $isManager = fn (User $member): bool => ($roleNames[$member->id] ?? null) === 'Admin' || $member->email === $tenant->email;
        $leavesAManager = $tenant->members()->whereKeyNot($member->getKey())->get()->contains($isManager);

        if ($isManager($member) && ! $leavesAManager) {
            return redirect()->route('platform.nurseries.show', $tenant)
                ->with('error', 'عيّن مديراً آخر لـ ' . $tenant->name . ' قبل إخراج ' . $member->name);
        }

        $this->membership->remove($member, $tenant->id);
        AuditLogger::event('updated', 'أُخرج ' . $member->name . ' من الروضة', $tenant);

        return redirect()->route('platform.nurseries.show', $tenant)
            ->with('success', 'أُخرج ' . $member->name . ' من ' . $tenant->name . ' — لم يعد يصل إلى بياناتها');
    }

    public function updatePassword(UpdateNurseryUserPasswordRequest $request, Tenant $tenant, string $user): RedirectResponse
    {
        $member = $this->memberOf($tenant, $user);
        $member->update(['password' => Hash::make($request->validated('password'))]);
        AuditLogger::event('updated', 'تغيير كلمة مرور ' . $member->name, $tenant);

        return redirect()->route('platform.nurseries.show', $tenant)
            ->with('success', 'تم تغيير كلمة مرور ' . $member->name);
    }

    /** A member of this nursery, resolved outside the tenant scope (the platform owner may be standing elsewhere). */
    private function memberOf(Tenant $tenant, string $user): User
    {
        return $tenant->members()->where('users.id', $user)->firstOrFail();
    }
}
