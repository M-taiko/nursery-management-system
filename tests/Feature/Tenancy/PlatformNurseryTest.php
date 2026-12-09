<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** The platform's nursery register: who may run it, and what suspending, entering and staffing a nursery does. */
class PlatformNurseryTest extends TestCase
{
    use RefreshDatabase;

    private function platformOwner(): User
    {
        app(RolesAndPermissionsSeeder::class)->seedPermissions();

        $tenant = Tenant::firstOrCreate(['slug' => 'platform'], ['name' => 'Platform', 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);

        return User::updateOrCreate(['email' => 'owner@platform.test'], [
            'name' => 'Platform Owner', 'password' => 'password',
            'email_verified_at' => now(), 'is_super_admin' => true, 'tenant_id' => $tenant->id,
        ]);
    }

    private function nurseryMember(string $email, string $role = 'Admin', ?string $nursery = 'Al Noor'): User
    {
        $tenant = Tenant::firstOrCreate(['slug' => $nursery], ['name' => $nursery, 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
        app(RolesAndPermissionsSeeder::class)->seedPermissions();
        app(RolesAndPermissionsSeeder::class)->seedRolesFor($tenant);

        $user = User::create([
            'name' => 'Member ' . $email, 'email' => $email, 'password' => 'password',
            'email_verified_at' => now(), 'tenant_id' => $tenant->id,
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
        $user->assignRole($role);

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nursery_name' => 'روضة الحق',
            'branch_name' => 'المقر الرئيسي',
            'phone' => '01000000000',
            'email' => 'admin@alhaqq.test',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ], $overrides);
    }

    private function createdNursery(): Tenant
    {
        $this->actingAs($this->platformOwner());
        $this->post(route('platform.nurseries.store'), $this->payload())->assertRedirect();

        return Tenant::where('name', 'روضة الحق')->firstOrFail();
    }

    private function loginErrors(array $credentials): array
    {
        // The login page turns away whoever is already signed in (a previous actingAs), so start signed out.
        $this->app['auth']->logout();

        $response = $this->post('/login', $credentials);

        // A failed login is turned back to the form; a successful one goes on to the dashboard.
        return $response->baseResponse->getSession()->get('errors')?->getBag('default')->toArray() ?? [];
    }

    public function test_a_super_admin_creates_a_nursery_with_its_manager(): void
    {
        $tenant = $this->createdNursery();

        $this->assertSame('admin@alhaqq.test', $tenant->email);
        $this->assertSame(1, $tenant->branches()->count());

        // The nursery's email is the manager's, and a manager created here is called المدير.
        $manager = User::allTenants()->where('email', 'admin@alhaqq.test')->firstOrFail();
        $this->assertSame('المدير', $manager->name);
        $this->assertSame($tenant->id, $manager->tenant_id);
        $this->assertFalse($manager->is_super_admin);

        // Seen from the platform owner's session, the list still finds the new nursery's manager.
        $this->assertSame($manager->id, $tenant->fresh()->admin?->id);
        $this->assertSame('Admin', $tenant->memberRoleNames()[$manager->id]);
    }

    public function test_an_existing_account_without_a_nursery_becomes_the_manager(): void
    {
        $free = User::create(['name' => 'Umm Haqq', 'email' => 'umm@alhaqq.test', 'password' => 'password', 'email_verified_at' => now()]);

        $this->actingAs($this->platformOwner());
        $this->post(route('platform.nurseries.store'), $this->payload(['email' => 'umm@alhaqq.test', 'password' => null, 'password_confirmation' => null]))
            ->assertRedirect();

        $tenant = Tenant::where('name', 'روضة الحق')->firstOrFail();

        // The same account, not a second one, keeping its name and its own password.
        $this->assertSame(1, User::allTenants()->where('email', 'umm@alhaqq.test')->count());
        $this->assertSame($tenant->id, $free->fresh()->tenant_id);
        $this->assertSame('Umm Haqq', $tenant->fresh()->admin?->name);
        $this->assertSame([], $this->loginErrors(['email' => 'umm@alhaqq.test', 'password' => 'password']));
    }

    public function test_a_nursery_admin_cannot_reach_the_platform_screen(): void
    {
        $admin = $this->nurseryMember('admin@alnoor.test');

        $this->actingAs($admin);
        $this->get(route('platform.nurseries.index'))->assertForbidden();

        $this->actingAs($admin);
        $this->post(route('platform.nurseries.store'), $this->payload())->assertForbidden();
        $this->assertSame(0, Tenant::where('name', 'روضة الحق')->count());
    }

    public function test_an_email_that_runs_one_nursery_may_run_another(): void
    {
        $first = $this->nurseryMember('admin@alnoor.test');

        $this->actingAs($this->platformOwner());
        // No password: the account already exists.
        $this->post(route('platform.nurseries.store'), $this->payload(['email' => 'admin@alnoor.test', 'password' => null, 'password_confirmation' => null]))
            ->assertRedirect();

        $second = Tenant::where('name', 'روضة الحق')->firstOrFail();

        // One account, two nurseries, its own role in each.
        $this->assertSame(1, User::allTenants()->where('email', 'admin@alnoor.test')->count());
        $this->assertSame('Admin', $second->fresh()->memberRoleNames()[$first->id]);
        $this->assertSame('Admin', $first->tenant->fresh()->memberRoleNames()[$first->id]);
        $this->assertSame($first->tenant_id, $first->fresh()->tenant_id);
    }

    public function test_the_new_manager_sees_only_their_nursery(): void
    {
        $this->nurseryMember('admin@alnoor.test');
        $this->createdNursery();

        $this->actingAs(User::allTenants()->where('email', 'admin@alhaqq.test')->firstOrFail());
        $this->get('/admin/users')->assertOk()->assertSee('المدير')->assertDontSee('admin@alnoor.test');
    }

    public function test_the_nursery_name_and_phone_can_be_edited(): void
    {
        $tenant = $this->createdNursery();

        $this->put(route('platform.nurseries.update', $tenant), ['nursery_name' => 'روضة الحق النموذجية', 'phone' => '02'])
            ->assertRedirect();

        $tenant->refresh();
        $this->assertSame('روضة الحق النموذجية', $tenant->name);
        $this->assertSame('02', $tenant->phone);
    }

    public function test_a_suspended_nursery_refuses_login_and_ends_live_sessions(): void
    {
        $member = $this->nurseryMember('admin@alnoor.test');
        $tenant = $member->tenant;

        $this->assertSame([], $this->loginErrors(['email' => 'admin@alnoor.test', 'password' => 'password']));

        $this->actingAs($this->platformOwner());
        $this->post(route('platform.nurseries.active', $tenant))->assertRedirect();

        $this->assertFalse($tenant->fresh()->is_active);

        // A live session is closed on its next request.
        $this->actingAs($member);
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        // And a fresh login lands nowhere while the nursery is closed.
        $this->post('/login', ['email' => 'admin@alnoor.test', 'password' => 'password']);
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        // The platform owner may still step in to switch it back on.
        $this->actingAs($this->platformOwner());
        $this->post(route('platform.nurseries.active', $tenant))->assertRedirect();
        $this->assertTrue($tenant->fresh()->is_active);
    }

    public function test_the_platform_owner_adds_a_member_and_sets_their_password(): void
    {
        $tenant = $this->createdNursery();

        $this->post(route('platform.nurseries.users.store', $tenant), [
            'name' => 'Umm Haqq', 'email' => 'teacher@alhaqq.test', 'role' => 'Teacher',
            'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ])->assertRedirect();

        $teacher = User::allTenants()->where('email', 'teacher@alhaqq.test')->firstOrFail();
        $this->assertSame($tenant->id, $teacher->tenant_id);
        $this->assertSame('Teacher', $tenant->fresh()->memberRoleNames()[$teacher->id]);

        // A role belonging to another nursery is not a role of this one.
        $other = $this->nurseryMember('admin@alnoor.test');
        Role::create(['name' => 'Outsider', 'guard_name' => 'web', 'tenant_id' => $other->tenant_id]);
        $this->post(route('platform.nurseries.users.store', $tenant), [
            'name' => 'X', 'email' => 'x@alhaqq.test', 'role' => 'Outsider',
            'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ])->assertSessionHasErrors('role');

        $this->put(route('platform.nurseries.users.password', [$tenant, $teacher->id]), [
            'password' => 'Changed123!', 'password_confirmation' => 'Changed123!',
        ])->assertRedirect();

        // The new password opens the door and the old one no longer does.
        $this->assertSame([], $this->loginErrors(['email' => 'teacher@alhaqq.test', 'password' => 'Changed123!']));
        $this->assertArrayHasKey('email', $this->loginErrors(['email' => 'teacher@alhaqq.test', 'password' => 'Secret123!']));
    }

    public function test_a_member_leaves_a_nursery_but_the_last_manager_stays(): void
    {
        $tenant = $this->createdNursery();

        $this->post(route('platform.nurseries.users.store', $tenant), [
            'name' => 'Leaving Soon', 'email' => 'leaver@alhaqq.test', 'role' => 'Teacher',
            'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ])->assertRedirect();

        $leaver = User::allTenants()->where('email', 'leaver@alhaqq.test')->firstOrFail();

        // The only manager is the door this nursery's team signs in through.
        $manager = $tenant->admin;
        $this->delete(route('platform.nurseries.users.destroy', [$tenant, $manager->id]))->assertSessionHas('error');
        $this->assertArrayHasKey($manager->id, $tenant->fresh()->memberRoleNames());

        $this->delete(route('platform.nurseries.users.destroy', [$tenant, $leaver->id]))
            ->assertRedirect(route('platform.nurseries.show', $tenant))
            ->assertSessionHas('success');

        $this->assertArrayNotHasKey($leaver->id, $tenant->fresh()->memberRoleNames());
        $this->assertModelExists($leaver);
    }

    public function test_a_member_can_be_handed_the_nursery(): void
    {
        $tenant = $this->createdNursery();

        $this->post(route('platform.nurseries.users.store', $tenant), [
            'name' => 'New Manager', 'email' => 'second@alhaqq.test', 'role' => 'Accountant',
            'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ])->assertRedirect();

        $second = User::allTenants()->where('email', 'second@alhaqq.test')->firstOrFail();
        $this->post(route('platform.nurseries.users.manager', [$tenant, $second->id]))->assertRedirect();

        $tenant->refresh();
        $this->assertSame('second@alhaqq.test', $tenant->email);
        $this->assertSame('New Manager', $tenant->admin?->name);
        $this->assertSame('Admin', $tenant->memberRoleNames()[$second->id]);
    }

    public function test_entering_a_nursery_scopes_the_platform_owner_to_it(): void
    {
        $this->nurseryMember('admin@alnoor.test');
        $tenant = $this->createdNursery();

        // The platform pages list every nursery; the nursery's own pages only the one entered.
        $this->get(route('platform.nurseries.index'))->assertOk()->assertSee('روضة الحق')->assertSee('Al Noor');

        $this->post(route('platform.nurseries.enter', $tenant))->assertRedirect(route('dashboard', absolute: false));
        $this->get('/admin/users')->assertOk()->assertSee('المدير')->assertDontSee('admin@alnoor.test');

        $this->post(route('platform.leave'))->assertRedirect(route('dashboard', absolute: false));

        // Out of every nursery again: the platform's dashboard, and nursery pages stay closed until one is entered.
        $this->get('/dashboard')->assertOk()->assertSee('الحضانات اليوم');
        $this->get('/admin/users')->assertRedirect(route('platform.overview'));
    }

    public function test_an_owner_whose_own_nursery_is_one_of_them_can_still_stand_outside(): void
    {
        $tenant = $this->createdNursery();
        $owner = $this->platformOwner();
        $owner->update(['tenant_id' => $tenant->id]);
        $this->actingAs($owner->fresh());

        // Signs in inside their own nursery, as any account does.
        $this->get('/dashboard')->assertOk()->assertSee('روضة الحق');

        // Leaving is a choice that is kept: the account's own nursery does not pull them back in.
        $this->post(route('platform.leave'))->assertRedirect(route('dashboard', absolute: false));
        $this->get('/dashboard')->assertOk()->assertSee('الحضانات اليوم');
        $this->get('/platform/nurseries')->assertOk();

        // And choosing one from the menu takes them back inside.
        $this->post(route('nursery.switch'), ['nursery_id' => $tenant->id])->assertRedirect(route('dashboard', absolute: false));
        $this->get('/dashboard')->assertOk()->assertDontSee('الحضانات اليوم');
    }

    public function test_a_nursery_admin_cannot_touch_the_platform_owner_or_another_nursery(): void
    {
        $owner = $this->platformOwner();
        $admin = $this->nurseryMember('admin@alnoor.test');
        $teacher = $this->nurseryMember('teacher@alnoor.test', 'Teacher');

        // Inside its own nursery: a manager resets a team member's password.
        $this->actingAs($admin);
        $this->put(route('admin.users.update', $teacher), [
            'name' => $teacher->name, 'email' => $teacher->email, 'role' => 'Teacher',
            'password' => 'Changed123!', 'password_confirmation' => 'Changed123!', 'is_active' => true,
        ])->assertRedirect();

        // An account of another nursery doesn't resolve at all.
        $this->get(route('admin.users.edit', $owner))->assertNotFound();

        // The platform owner's account is out of reach even when it sits in the admin's own nursery.
        $owner->update(['tenant_id' => $admin->tenant_id]);
        $this->get(route('admin.users.edit', $owner))->assertForbidden();
        $this->put(route('admin.users.update', $owner), [
            'name' => 'Hijacked', 'email' => $owner->email, 'role' => 'Admin',
            'password' => 'Hijacked123!', 'is_active' => true,
        ])->assertForbidden();
        $this->assertSame('Platform Owner', $owner->fresh()->name);
    }

    public function test_a_deleted_nursery_signs_its_members_out(): void
    {
        $member = $this->nurseryMember('admin@alnoor.test');
        $tenant = $member->tenant;

        $this->actingAs($this->platformOwner());
        $this->delete(route('platform.nurseries.destroy', $tenant))->assertRedirect();

        $this->actingAs($member->fresh());
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_platform_owner_may_stand_outside_every_nursery(): void
    {
        $owner = $this->platformOwner();
        $owner->update(['tenant_id' => null]);

        $this->actingAs($owner);
        // Outside every nursery the dashboard is the whole platform's.
        $this->get('/dashboard')->assertOk()->assertSee('الحضانات اليوم');
        $this->get(route('platform.overview'))->assertOk();
        $this->get(route('platform.users.index'))->assertOk();
        $this->get(route('platform.nurseries.index'))->assertOk();
    }
}
