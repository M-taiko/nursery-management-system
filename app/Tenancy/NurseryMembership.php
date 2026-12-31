<?php

namespace App\Tenancy;

use App\Auditing\AuditLogger;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Which nurseries an account belongs to: it belongs to a nursery by holding a
 * role in it. One email may therefore run one nursery, teach in another and
 * be a parent in a third — each with its own data and its own role.
 */
class NurseryMembership
{
    public function __construct(private PermissionRegistrar $registrar) {}

    /**
     * The nurseries the account holds a role in.
     *
     * @return Collection<int, int>
     */
    public function nurseryIds(User $user): Collection
    {
        $pivot = $this->pivot();

        return DB::table($pivot)
            ->where('model_type', $user->getMorphClass())
            ->where('model_id', $user->getKey())
            ->whereNotNull('tenant_id')
            ->distinct()
            ->pluck('tenant_id');
    }

    /** Legacy accounts (a nursery on the row, no role yet) still belong to their nursery. */
    public function belongs(User $user, int $nurseryId): bool
    {
        return $this->nurseryIds($user)->contains($nurseryId)
            || ($user->tenant_id !== null && (int) $user->tenant_id === $nurseryId);
    }

    /**
     * A platform owner's account, or one that also sits in another nursery. Its sign-in
     * details open more than one nursery's doors, so no single nursery may change them.
     */
    public function isManagedByPlatform(User $user): bool
    {
        return $user->is_super_admin || $this->nurseryIds($user)->count() > 1;
    }

    public function roleIn(User $user, int $nurseryId): ?string
    {
        $roles = config('permission.table_names.roles');

        return DB::table($this->pivot())
            ->join($roles, "{$roles}.id", '=', $this->pivot() . '.role_id')
            ->where($this->pivot() . '.model_type', $user->getMorphClass())
            ->where($this->pivot() . '.model_id', $user->getKey())
            ->where($this->pivot() . '.tenant_id', $nurseryId)
            ->value("{$roles}.name");
    }

    /** Gives the account a role in a nursery; it replaces the role held there, and leaves other nurseries alone. */
    public function assign(User $user, int $nurseryId, string $role): void
    {
        $this->noteRoleChange($user, $nurseryId, $this->roleIn($user, $nurseryId), $role);

        $this->withinNursery($nurseryId, fn () => $user->syncRoles([$role]));

        $this->refreshHome($user);
    }

    /** Takes the account out of a nursery; its roles in the others stay. */
    public function remove(User $user, int $nurseryId): void
    {
        $this->noteRoleChange($user, $nurseryId, $this->roleIn($user, $nurseryId), null);

        $this->withinNursery($nurseryId, fn () => $user->syncRoles([]));

        $this->refreshHome($user);
    }

    /**
     * Replaces every membership at once.
     *
     * @param  array<int, string>  $roles  nursery id => role name
     */
    public function sync(User $user, array $roles): void
    {
        $before = $this->rolesByNursery($user);
        $after = array_map('strval', $roles);

        foreach ($this->nurseryIds($user) as $nurseryId) {
            $this->withinNursery((int) $nurseryId, fn () => $user->syncRoles([]));
        }

        foreach ($roles as $nurseryId => $role) {
            $this->withinNursery((int) $nurseryId, fn () => $user->syncRoles([$role]));
        }

        $this->refreshHome($user);

        foreach (array_keys($before + $after) as $nurseryId) {
            $from = $before[$nurseryId] ?? null;
            $to = $after[$nurseryId] ?? null;

            if ($from !== $to) {
                $this->noteRoleChange($user, (int) $nurseryId, $from, $to);
            }
        }
    }

    /** Every role the account holds, by nursery: nursery id => role name. */
    public function rolesByNursery(User $user): array
    {
        $roles = config('permission.table_names.roles');
        $pivot = $this->pivot();

        return DB::table($pivot)
            ->join($roles, "{$roles}.id", '=', "{$pivot}.role_id")
            ->where("{$pivot}.model_type", $user->getMorphClass())
            ->where("{$pivot}.model_id", $user->getKey())
            ->whereNotNull("{$pivot}.tenant_id")
            ->distinct()
            ->pluck("{$roles}.name", "{$pivot}.tenant_id")
            ->map(fn (string $role) => $role)
            ->all();
    }

    /** A role given or taken back is an act worth a trail, filed under the nursery it concerns. */
    private function noteRoleChange(User $user, int $nurseryId, ?string $from, ?string $to): void
    {
        if ($from === $to || ! AuditLogger::$enabled) {
            return;
        }

        $nursery = Tenant::query()->withTrashed()->find($nurseryId);
        $what = match (true) {
            $from === null => "أُعطي {$user->name} دور «{$to}»",
            $to === null => "سُحب من {$user->name} دور «{$from}»",
            default => "تغيّر دور {$user->name} من «{$from}» إلى «{$to}»",
        };

        AuditLogger::event('updated', $what, $nursery);
    }

    /**
     * The nursery kept on the account's own row (users.tenant_id) is its home:
     * the first one it enters. It stays put while the account still belongs
     * to it, and moves to a remaining nursery otherwise.
     */
    public function refreshHome(User $user): void
    {
        $nurseryIds = $this->nurseryIds($user);

        if ($nurseryIds->isEmpty()) {
            return;
        }

        if (! $nurseryIds->contains(fn ($id) => (int) $id === (int) $user->tenant_id)) {
            $user->update(['tenant_id' => $nurseryIds->first(), 'branch_id' => null]);
        }
    }

    private function withinNursery(int $nurseryId, callable $callback): void
    {
        $previousTeam = $this->registrar->getPermissionsTeamId();

        $this->registrar->setPermissionsTeamId($nurseryId);
        $callback();
        $this->registrar->setPermissionsTeamId($previousTeam);
    }

    private function pivot(): string
    {
        return config('permission.table_names.model_has_roles');
    }
}
