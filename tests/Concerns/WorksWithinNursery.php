<?php

namespace Tests\Concerns;

use App\Models\Classroom;
use App\Models\Stage;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\PermissionRegistrar;

/** A nursery with one admin, one stage, one classroom and one parent, all reachable through the admin's session. */
trait WorksWithinNursery
{
    private Tenant $tenant;

    private User $admin;

    private int $stageId;

    private int $classroomId;

    private User $parent;

    private int $otherTenantId;

    private function setUpNursery(): void
    {
        app(RolesAndPermissionsSeeder::class)->seedPermissions();


        $this->tenant = Tenant::create(['name' => 'Al Noor', 'slug' => 'alnoor', 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
        $branch = $this->tenant->branches()->create(['name' => 'المقر', 'code' => 'MAIN', 'is_active' => true]);
        app(RolesAndPermissionsSeeder::class)->seedRolesFor($this->tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@alnoor.test', 'password' => 'password',
            'tenant_id' => $this->tenant->id, 'branch_id' => $branch->id,
        ]);
        $this->admin->assignRole('Admin');

        [$this->stageId, $this->classroomId] = app(TenantContext::class)->runFor($this->tenant, $branch, function () {
            $stage = Stage::create(['name' => 'KG1', 'slug' => 'kg1', 'age_from' => 3, 'age_to' => 4, 'is_active' => true]);
            $classroom = Classroom::create(['name' => 'A', 'stage_id' => $stage->id, 'is_active' => true]);

            return [$stage->id, $classroom->id];
        });

        $this->parent = $this->accountInNursery('parent@alnoor.test', 'Parent');
    }

    /** An account that holds a role in this nursery, as the seeders and the platform both make one. */
    private function accountInNursery(string $email, string $role): User
    {
        $user = User::create(['name' => 'Owner of ' . $email, 'email' => $email, 'password' => 'password']);

        app(NurseryMembership::class)->assign($user, $this->tenant->id, $role);

        return $user;
    }

    /** An account whose only home is another nursery, so it is invisible here until it gains a role in this one. */
    private function accountInOtherNursery(string $email, string $role): User
    {
        $other = Tenant::create(['name' => 'Elsewhere', 'slug' => 'elsewhere', 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);

        app(RolesAndPermissionsSeeder::class)->seedRolesFor($other);

        $user = User::create(['name' => 'Elsewhere ' . $email, 'email' => $email, 'password' => 'password']);

        app(NurseryMembership::class)->assign($user, $other->id, $role);

        $this->otherTenantId = (int) $other->id;

        return $user;
    }
}
