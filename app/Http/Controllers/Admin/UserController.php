<?php

namespace App\Http\Controllers\Admin;

use App\Services\AccountHistory;
use App\Auditing\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private TenantContext $context) {}

    /** Staff directory (everyone except parents). */
    public function index(Request $request)
    {
        $staff = User::query()
            ->where(fn ($q) => $q->whereNull('is_super_admin')->orWhere('is_super_admin', false))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Parent'))
            ->when($request->input('role'), fn ($q, $role) => $q->whereHas('roles', fn ($r) => $r->where('name', $role)))
            ->when($request->input('search'), function ($q, $search) {
                $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            })
            ->with(['roles', 'branch'])
            ->orderBy('name')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'staff' => $staff,
            'roles' => $this->staffRoles(),
            'branches' => $this->context->branchesFor($request->user()),
            // Rows this nursery may not change: their edit and delete would be refused.
            'managedByPlatform' => $staff->getCollection()->filter(fn (User $member) => $this->isManagedByPlatform($member))->mapWithKeys(fn (User $member) => [$member->id => true])->all(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.users.create', $this->formContext(new User(), $request->user()));
    }

    public function store(StoreStaffRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'job_title' => $validated['job_title'] ?? null,
            'hire_date' => $validated['hire_date'] ?? null,
            'base_salary' => $validated['base_salary'] ?? null,
            'national_id' => $validated['national_id'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
        ]);

        $user->assignRole($validated['role']);

        return redirect()->route('admin.users.index')
            ->with('success', 'تم إضافة ' . $validated['name'] . ' إلى فريق العمل');
    }

    public function edit(Request $request, User $user)
    {
        $this->forbidTouchingPlatformOwner($user);

        return view('admin.users.edit', $this->formContext($user, $request->user()));
    }

    public function update(UpdateStaffRequest $request, User $user)
    {
        $this->forbidTouchingPlatformOwner($user);

        $validated = $request->validated();

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $validated['is_active'] ?? false,
            'job_title' => $validated['job_title'] ?? null,
            'hire_date' => $validated['hire_date'] ?? null,
            'base_salary' => $validated['base_salary'] ?? null,
            'national_id' => $validated['national_id'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
        ]);

        if (! empty($validated['password'])) {
            $user->update(['password' => Hash::make($validated['password'])]);
            AuditLogger::event('updated', 'تغيير كلمة مرور ' . $user->name, $this->context->tenant());
        }

        if ($user->getRoleNames()->first() !== $validated['role']) {
            AuditLogger::event('updated', 'تغيّر دور ' . $user->name . ' إلى «' . $validated['role'] . '»', $this->context->tenant());
            $user->syncRoles([$validated['role']]);
        }

        $this->syncTeachingAssignments($user, $validated);

        return redirect()->route('admin.users.index')
            ->with('success', 'تم تحديث بيانات ' . $validated['name']);
    }

    public function destroy(User $user)
    {
        $this->forbidTouchingPlatformOwner($user);

        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'لا يمكنك حذف حسابك الشخصي');
        }

        if (AccountHistory::exists($user)) {
            return redirect()->route('admin.users.index')->with('error', AccountHistory::REFUSAL);
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'تم حذف ' . $user->name);
    }

    /**
     * A nursery manages staff that belong to it alone. The platform owner's
     * account, and an account that also sits in other nurseries, are the
     * platform owner's to change — a nursery must not reach into another one.
     */
    private function forbidTouchingPlatformOwner(User $user): void
    {
        abort_if($this->isManagedByPlatform($user), 403);
    }

    /** Another platform owner's account, or one that also sits in other nurseries: the platform owner's to change, not this nursery's. */
    private function isManagedByPlatform(User $user): bool
    {
        return ($user->is_super_admin && $user->id !== auth()->id())
            || app(\App\Tenancy\NurseryMembership::class)->nurseryIds($user)->count() > 1;
    }

    /** Roles available in this tenant, minus Parent (parents come from the children module). */
    private function staffRoles()
    {
        $tenantId = $this->context->tenantId();

        return Role::where('tenant_id', $tenantId)
            ->where('name', '!=', 'Parent')
            ->orderBy('name')
            ->pluck('name');
    }

    private function formContext(User $user, ?User $actor): array
    {
        return [
            'user' => $user,
            'roles' => $this->staffRoles(),
            'branches' => collect($actor ? $this->context->branchesFor($actor) : []),
            'classrooms' => Classroom::where('is_active', true)->with('stage')->orderBy('name')->get(),
            'subjects' => Subject::active()->orderBy('name')->get(),
        ];
    }

    private function syncTeachingAssignments(User $user, array $validated): void
    {
        if ($validated['role'] !== 'Teacher' || ! array_key_exists('assignments', $validated)) {
            return;
        }

        $user->teacherSubjects()->detach();

        $assignments = collect($validated['assignments'] ?? [])
            ->unique(fn ($row) => ($row['subject_id'] ?? '').'-'.($row['classroom_id'] ?? ''));

        foreach ($assignments as $assignment) {
            if (! empty($assignment['subject_id']) && ! empty($assignment['classroom_id'])) {
                $user->teacherSubjects()->attach($assignment['subject_id'], [
                    'classroom_id' => $assignment['classroom_id'],
                ]);
            }
        }
    }
}
