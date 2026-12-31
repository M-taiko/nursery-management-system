<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Onboards a nursery: the tenant, its first branch, its role set and the
 * manager its email names. Used by the platform's nursery screen: only a
 * platform owner opens a nursery.
 */
class CreateNursery
{
    public const NEW_MANAGER_NAME = 'المدير';

    public function __construct(private TenantContext $context, private NurseryMembership $membership) {}

    /**
     * @param  array{nursery_name: string, branch_name: string, phone?: ?string, email: string, name?: string, password?: ?string, existing_user_id?: int|null}  $data
     */
    public function __invoke(array $data): Tenant
    {
        app(RolesAndPermissionsSeeder::class)->seedPermissions();

        return DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['nursery_name'],
                'slug' => $this->uniqueSlug($data['nursery_name']),
                'locale' => 'ar',
                'currency' => 'EGP',
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'],
                'is_active' => true,
            ]);

            $tenant->branches()->create([
                'name' => $data['branch_name'],
                'code' => 'MAIN',
                'is_active' => true,
            ]);

            app(RolesAndPermissionsSeeder::class)->seedRolesFor($tenant);

            // Created inside the new nursery so the account is stamped as its own.
            $manager = $this->context->runFor($tenant, null, function () use ($data) {
                if (! empty($data['existing_user_id'])) {
                    return User::allTenants()->whereKey($data['existing_user_id'])->firstOrFail();
                }

                return $this->newManager($data);
            });

            $this->membership->assign($manager, $tenant->id, 'Admin');

            return $tenant;
        });
    }

    private function newManager(array $data): User
    {
        $manager = User::create([
            'name' => $data['name'] ?? self::NEW_MANAGER_NAME,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
            'is_active' => true,
            'tenant_id' => null,
            'branch_id' => null,
            'job_title' => 'مدير الروضة',
        ]);

        event(new Registered($manager));

        return $manager;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'nursery';
        $slug = $base;

        while (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . Str::lower(Str::random(4));
        }

        return $slug;
    }
}
