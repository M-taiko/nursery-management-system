<?php

namespace App\Http\Controllers\Platform;

use App\Services\AccountHistory;
use App\Auditing\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlatformUserRequest;
use App\Http\Requests\UpdatePlatformUserRequest;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\NurseryMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/** Every account on the platform — whichever nurseries it belongs to — managed by the platform owner. */
class UserController extends Controller
{
    public function __construct(private NurseryMembership $membership) {}

    public function index(Request $request)
    {
        $nursery = $request->input('nursery');
        $role = $request->input('role');

        $users = User::allTenants()
            ->with(['tenant'])
            ->when($request->input('search'), fn ($query, $search) => $query
                ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($nursery === 'none', fn ($query) => $query->whereNull('tenant_id')->whereNotExists($this->inAnyNursery()))
            ->when($nursery !== 'none' && $nursery, fn ($query) => $query->whereExists($this->inNursery((int) $nursery)))
            ->when($role === 'superadmin', fn ($query) => $query->where('is_super_admin', true))
            ->when($role && $role !== 'superadmin', fn ($query) => $query->whereExists($this->withRole($role)))
            ->orderBy('name')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('platform.users.index', [
            'users' => $users,
            'memberships' => $this->membershipsOf($users),
            'nurseries' => Tenant::orderBy('name')->get(),
            'roles' => Role::distinct()->orderBy('name')->pluck('name'),
        ]);
    }

    public function create()
    {
        return view('platform.users.create', $this->formContext(new User(), []));
    }

    public function store(StorePlatformUserRequest $request)
    {
        $validated = $request->validated();

        $user = User::allTenants()->find($validated['existing_user_id'] ?? 0)
            ?? User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(),
                'is_active' => true,
                'tenant_id' => null,
            ]);

        // An account that already exists keeps its own name; the form's name field is for a new one.
        if (! empty($validated['existing_user_id'])) {
            $validated['name'] = $user->name;
        }

        $this->place($user, $validated, $request->memberships(), keepOwnAccess: false);

        return redirect()->route('platform.users.index')
            ->with('success', 'تم حفظ ' . $user->name . ' — يعمل في ' . count($request->memberships()) . ' روضة');
    }

    public function edit(string $user)
    {
        $user = $this->account($user);

        return view('platform.users.edit', $this->formContext($user, $this->roleByNursery($user)));
    }

    public function update(UpdatePlatformUserRequest $request, string $user): RedirectResponse
    {
        $account = $this->account($user);
        $validated = $request->validated();

        // Whoever is signed in right now can't lock themselves out of the platform.
        if ($account->id === $request->user()->id) {
            unset($validated['is_active'], $validated['is_super_admin']);
        }

        $this->place($account, $validated, $request->memberships(), keepOwnAccess: $account->id === $request->user()->id);

        return redirect()->route('platform.users.index')
            ->with('success', 'تم تحديث بيانات ' . $account->name);
    }

    public function destroy(Request $request, string $user): RedirectResponse
    {
        $account = $this->account($user);

        if ($account->id === $request->user()->id) {
            return redirect()->route('platform.users.index')
                ->with('error', 'لا يمكنك حذف حسابك الشخصي');
        }

        if (AccountHistory::exists($account)) {
            return redirect()->route('platform.users.index')->with('error', AccountHistory::REFUSAL);
        }

        $account->delete();

        return redirect()->route('platform.users.index')
            ->with('success', 'تم حذف ' . $account->name);
    }

    /** Writes everything the form decides about an account: details, access, and its nurseries with the role in each. */
    private function place(User $user, array $validated, array $memberships, bool $keepOwnAccess): void
    {
        $user->update([
            'name' => $validated['name'] ?? $user->name,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'is_super_admin' => $keepOwnAccess || (bool) ($validated['is_super_admin'] ?? false),
        ]);

        if (! empty($validated['password'])) {
            $user->update(['password' => Hash::make($validated['password'])]);
            AuditLogger::event('updated', 'تغيير كلمة مرور ' . $user->name);
        }

        // A pinned branch only means something while the account is in that branch's nursery.
        $pinnedNursery = $user->branch_id === null ? null : Branch::whereKey($user->branch_id)->value('tenant_id');

        if ($pinnedNursery !== null && ! array_key_exists($pinnedNursery, $memberships)) {
            $user->update(['branch_id' => null]);
        }

        $this->membership->sync($user, $memberships);

        // In no nursery: the account's own row must not name one (it may have been stamped by the request's).
        if ($memberships === []) {
            $user->update(['tenant_id' => null, 'branch_id' => null]);
        }
    }

    private function account(string $user): User
    {
        return User::allTenants()->findOrFail($user);
    }

    /** @param  array<int, string>  $rolesByNursery */
    private function formContext(User $user, array $rolesByNursery): array
    {
        $nurseries = Tenant::orderBy('name')->get();

        return [
            'user' => $user,
            'membershipRows' => $this->membershipRows($rolesByNursery),
            'nurseryOptions' => $nurseries->mapWithKeys(fn ($nursery) => [$nursery->id => $nursery->name])->all(),
            'roleOptions' => Role::distinct()->orderBy('name')->pluck('name')
                ->mapWithKeys(fn ($role) => [$role => $role === 'Admin' ? 'مدير الروضة' : $role])->all(),
        ];
    }

    /**
     * The form's membership rows: one per nursery the account is in, plus spare
     * blank rows to add more. On a failed save the submitted rows come back as typed.
     *
     * @param  array<int, string>  $rolesByNursery
     * @return array<int, array{tenant_id: int|string|null, role: string|null}>
     */
    private function membershipRows(array $rolesByNursery): array
    {
        if (old('memberships') !== null) {
            return array_values(old('memberships'));
        }

        $rows = [];

        foreach ($rolesByNursery as $nurseryId => $role) {
            $rows[] = ['tenant_id' => $nurseryId, 'role' => $role];
        }

        while (count($rows) < 3) {
            $rows[] = ['tenant_id' => null, 'role' => null];
        }

        return $rows;
    }

    /**
     * Every listed account's nurseries and roles: user id => [nursery name => role name].
     *
     * @return array<int, array<string, string>>
     */
    private function membershipsOf(iterable $users): array
    {
        $pivot = $this->pivot();
        $roles = config('permission.table_names.roles');
        $nurseryNames = Tenant::pluck('name', 'id');

        $rows = DB::table($pivot)
            ->join($roles, "{$roles}.id", '=', "{$pivot}.role_id")
            ->whereIn("{$pivot}.model_id", $this->accountIds($users))
            ->where("{$pivot}.model_type", (new User())->getMorphClass())
            ->orderBy("{$pivot}.tenant_id")
            ->get(["{$pivot}.model_id", "{$pivot}.tenant_id", "{$roles}.name"]);

        $memberships = [];

        foreach ($rows as $row) {
            $memberships[$row->model_id][$nurseryNames[$row->tenant_id] ?? $row->tenant_id] = $row->name;
        }

        return $memberships;
    }

    /** @return array<int, string> nursery id => the account's role there */
    private function roleByNursery(User $user): array
    {
        $pivot = $this->pivot();
        $roles = config('permission.table_names.roles');

        return DB::table($pivot)
            ->join($roles, "{$roles}.id", '=', "{$pivot}.role_id")
            ->where("{$pivot}.model_type", $user->getMorphClass())
            ->where("{$pivot}.model_id", $user->getKey())
            ->whereNotNull("{$pivot}.tenant_id")
            ->pluck("{$roles}.name", "{$pivot}.tenant_id")->all();
    }

    /** @return array<int, int> */
    private function accountIds(iterable $users): array
    {
        return collect($users instanceof \Illuminate\Pagination\LengthAwarePaginator ? $users->items() : $users)
            ->map(fn (User $user) => $user->getKey())->all();
    }

    /** A subquery: the account holds a role in the given nursery. */
    private function inNursery(int $nurseryId): \Closure
    {
        return fn ($query) => $query->selectRaw(1)->from($this->pivot())
            ->whereColumn($this->pivot() . '.model_id', 'users.id')
            ->where($this->pivot() . '.model_type', (new User())->getMorphClass())
            ->where($this->pivot() . '.tenant_id', $nurseryId);
    }

    /** A subquery: the account holds a role anywhere. */
    private function inAnyNursery(): \Closure
    {
        return fn ($query) => $query->selectRaw(1)->from($this->pivot())
            ->whereColumn($this->pivot() . '.model_id', 'users.id')
            ->where($this->pivot() . '.model_type', (new User())->getMorphClass());
    }

    /** A subquery: the account holds a role with this name in any nursery. */
    private function withRole(string $role): \Closure
    {
        $roles = config('permission.table_names.roles');

        return fn ($query) => $query->selectRaw(1)->from($this->pivot())
            ->join($roles, "{$roles}.id", '=', $this->pivot() . '.role_id')
            ->whereColumn($this->pivot() . '.model_id', 'users.id')
            ->where($this->pivot() . '.model_type', (new User())->getMorphClass())
            ->where("{$roles}.name", $role);
    }

    private function pivot(): string
    {
        return config('permission.table_names.model_has_roles');
    }
}
