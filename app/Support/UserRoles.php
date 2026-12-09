<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Role names of accounts, read from the role pivot directly. Spatie's roles()
 * relation is bound to the signed-in user's nursery, which is the wrong one
 * whenever the platform owner looks at another nursery's people.
 */
class UserRoles
{
    /**
     * @param  iterable<int>  $userIds
     * @return Collection<int, string> user id => role name
     */
    public static function namesFor(iterable $userIds): Collection
    {
        $roles = config('permission.table_names.roles');
        $modelHasRoles = config('permission.table_names.model_has_roles');

        return DB::table($modelHasRoles)
            ->join($roles, "{$roles}.id", '=', "{$modelHasRoles}.role_id")
            ->whereIn("{$modelHasRoles}.model_id", collect($userIds)->values()->all())
            ->where("{$modelHasRoles}.model_type", (new User())->getMorphClass())
            ->pluck("{$roles}.name", "{$modelHasRoles}.model_id");
    }
}
