<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles are team-scoped (one set per tenant). The permission catalogue is
 * global; each role gets its slice of it in every tenant that exists.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /** Permission catalogue per domain. */
    public const PERMISSIONS = [
        // System
        'manage tenants', 'manage settings', 'view audit log',

        // People
        'manage users', 'view users', 'manage staff', 'view staff',

        // Children & structure
        'manage children', 'view children', 'view classrooms',
        'manage stages', 'manage classrooms', 'manage subjects',

        // Attendance
        'record attendance', 'view attendance',

        // Billing
        'manage plans', 'manage subscriptions', 'manage invoices', 'record payments',
        'view invoices', 'view own invoices',

        // Finance
        'manage expenses', 'view expenses', 'manage vouchers', 'view vouchers', 'view reports',

        // HR
        'manage payroll', 'view payroll', 'manage leaves', 'view leaves',

        // Care
        'record care logs', 'view care logs', 'record incidents', 'view incidents', 'manage medications',

        // Transport
        'manage transport', 'record trips', 'view transport',

        // Learning
        'record evaluations', 'view evaluations', 'view own children evaluation',
        'record behavior', 'view behavior',
        'manage skills', 'record assessments', 'view assessments',
        'record activities', 'view activities',

        // Media
        'upload child photos', 'view child photos', 'delete child photos', 'view own children photos',
        'manage child photos',

        'message guardians', 'manage nursery posts',

        // Notifications
        'send notifications', 'view notifications',
    ];

    /** Role name => permission prefixes matched against the catalogue. */
    private const ROLES = [
        'Admin' => ['*'],
        'Manager' => [
            'view children', 'record attendance', 'view attendance', 'view invoices',
            'view expenses', 'view reports', 'view staff', 'view leaves',
            'view care logs', 'view incidents', 'view transport', 'view evaluations',
            'view behavior', 'view activities', 'view notifications', 'view users',
            'manage child photos', 'message guardians', 'manage nursery posts',
        ],
        'Teacher' => [
            'view children', 'view classrooms', 'record attendance', 'view attendance',
            'record evaluations', 'view evaluations', 'record behavior', 'view behavior',
            'record assessments', 'view assessments', 'record activities', 'view activities',
            'record care logs', 'view care logs', 'record incidents', 'view incidents',
            'upload child photos', 'view child photos', 'delete child photos',
            'view notifications',
        ],
        'Supervisor' => [
            'view children', 'view classrooms', 'record attendance', 'view attendance',
            'view evaluations', 'view behavior', 'view activities',
            'record care logs', 'view care logs', 'record incidents', 'view incidents',
            'manage medications', 'upload child photos', 'view child photos',
            'view transport', 'record trips', 'view notifications',
        ],
        'Accountant' => [
            'view children', 'manage invoices', 'record payments', 'view invoices',
            'manage plans', 'manage subscriptions',
            'manage expenses', 'view expenses', 'manage vouchers', 'view vouchers', 'view reports',
            'manage payroll', 'view payroll', 'view notifications', 'view staff',
        ],
        'Nurse' => [
            'view children', 'view care logs', 'record care logs',
            'manage medications', 'record incidents', 'view incidents',
            'view attendance', 'view notifications',
        ],
        'Driver' => [
            'view transport', 'record trips', 'view children', 'view attendance', 'view notifications',
        ],
        'Parent' => [
            'view own invoices', 'view own children evaluation', 'view own children photos',
            'view notifications', 'view transport', 'view care logs', 'view attendance',
            'view behavior', 'view evaluations', 'view activities', 'view incidents', 'view assessments',
        ],
    ];

    public function run(): void
    {
        $this->seedPermissions();
        Tenant::all()->each(fn (Tenant $tenant) => $this->seedRolesFor($tenant));
    }

    /** Ensures the permission catalogue exists — also called by tenant onboarding (registration). */
    public function seedPermissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
    }

    /** Called again by DemoDataSeeder once the demo tenant exists. */
    public function seedRolesFor(Tenant $tenant): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previous = $registrar->getPermissionsTeamId();

        app(TenantContext::class)->runFor($tenant, null, function () use ($tenant, $registrar) {
            $registrar->setPermissionsTeamId($tenant->id);

            foreach (self::ROLES as $name => $patterns) {
                $role = Role::firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                    'tenant_id' => $tenant->id,
                ]);

                $role->syncPermissions($this->resolvePermissionNames($patterns));
            }
        });

        $registrar->setPermissionsTeamId($previous);
    }

    /** Expand prefix patterns ('view children') against the catalogue. */
    private function resolvePermissionNames(array $patterns): array
    {
        if ($patterns === ['*']) {
            return self::PERMISSIONS;
        }

        return collect(self::PERMISSIONS)
            ->filter(fn (string $name) => collect($patterns)
                ->contains(fn (string $pattern) => str_starts_with($name, $pattern)))
            ->values()
            ->all();
    }
}
