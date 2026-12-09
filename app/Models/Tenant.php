<?php

namespace App\Models;

use App\Auditing\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Tenant extends Model
{
    use SoftDeletes, Auditable;

    protected $fillable = [
        'name',
        'slug',
        'locale',
        'currency',
        'sibling_discount_percent',
        'phone',
        'email',
        'address',
        'logo_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sibling_discount_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Every account of the nursery, whatever nursery the signed-in platform
     * owner is standing in: those holding a role in it, and legacy accounts
     * whose own row still names it.
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, config('permission.table_names.model_has_roles'), 'tenant_id', 'model_id')
            ->where(fn ($query) => $query
                ->where(config('permission.table_names.model_has_roles') . '.model_type', (new User())->getMorphClass())
                ->orWhere('users.tenant_id', $this->getKey()))
            ->withoutGlobalScopes(['tenant', 'branch'])
            ->with('branch')
            ->distinct();
    }

    /**
     * The account that runs the nursery: the one its email names, else its
     * longest-standing Admin. Shown on the platform's nursery list.
     */
    public function admin(): HasOne
    {
        $manager = $this->hasOne(User::class)->withoutGlobalScopes(['tenant', 'branch'])
            ->where(fn ($query) => $query
                ->whereExists(fn ($query) => $this->roleMembership($query, 'Admin'))
                ->when($this->email !== null, fn ($query) => $query->orWhere('email', $this->email)));

        // The nursery's own email names its manager; any other Admin stands in until it does.
        return $manager->orderByRaw('case when email = ? then 0 else 1 end', [$this->email ?? ''])->oldest();
    }

    /**
     * Each user's role inside this nursery, keyed by user id. Role names are
     * per nursery, so this reads the pivot directly instead of Spatie's
     * relation, which is bound to the signed-in user's nursery.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function memberRoleNames(): Collection
    {
        $roles = config('permission.table_names.roles');
        $modelHasRoles = config('permission.table_names.model_has_roles');

        return DB::table($modelHasRoles)
            ->join($roles, "{$roles}.id", '=', "{$modelHasRoles}.role_id")
            ->where("{$modelHasRoles}.model_type", (new User())->getMorphClass())
            ->where("{$roles}.tenant_id", $this->getKey())
            ->pluck("{$roles}.name", "{$modelHasRoles}.model_id");
    }

    /** A subquery restricting a users query to members holding a role in this nursery. */
    private function roleMembership(\Illuminate\Database\Query\Builder $query, string $role): \Illuminate\Database\Query\Builder
    {
        $roles = config('permission.table_names.roles');
        $modelHasRoles = config('permission.table_names.model_has_roles');

        return $query->selectRaw(1)
            ->from($modelHasRoles)
            ->join($roles, "{$roles}.id", '=', "{$modelHasRoles}.role_id")
            ->whereColumn("{$modelHasRoles}.model_id", 'users.id')
            ->where("{$modelHasRoles}.model_type", (new User())->getMorphClass())
            ->where("{$roles}.name", $role)
            ->where("{$roles}.tenant_id", $this->getKey());
    }

    public function activeBranches(): HasMany
    {
        return $this->branches()->where('is_active', true);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }
}
