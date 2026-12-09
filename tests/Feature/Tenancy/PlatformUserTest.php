<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\NurseryMembership;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** The platform's users page: every account on the platform, placed in one or more nurseries with a role in each. */
class PlatformUserTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $alNoor;

    private Tenant $alHaqq;

    protected function setUp(): void
    {
        parent::setUp();

        app(RolesAndPermissionsSeeder::class)->seedPermissions();
        $platform = Tenant::create(['name' => 'Platform', 'slug' => 'platform', 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);

        foreach (['Al Noor' => 'alnoor', 'Al Haqq' => 'alhaqq'] as $name => $slug) {
            $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
            $tenant->branches()->create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]);
            app(RolesAndPermissionsSeeder::class)->seedRolesFor($tenant);
        }

        $this->alNoor = Tenant::where('slug', 'alnoor')->firstOrFail();
        $this->alHaqq = Tenant::where('slug', 'alhaqq')->firstOrFail();

        $this->owner = User::create([
            'name' => 'Owner', 'email' => 'owner@platform.test', 'password' => 'password',
            'email_verified_at' => now(), 'is_super_admin' => true, 'tenant_id' => $platform->id,
        ]);
    }

    private function membership(?int $nursery, ?string $role): array
    {
        return ['tenant_id' => $nursery, 'role' => $role];
    }

    private function payload(array $memberships, array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Account', 'email' => 'new@x.test', 'memberships' => $memberships,
            'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ], $overrides);
    }

    public function test_the_owner_adds_an_account_with_a_role_in_any_nursery(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('platform.users.store'), $this->payload([$this->membership($this->alNoor->id, 'Teacher')]))
            ->assertRedirect(route('platform.users.index'));

        $user = User::allTenants()->where('email', 'new@x.test')->firstOrFail();
        $this->assertSame($this->alNoor->id, $user->tenant_id);
        $this->assertSame('Teacher', $this->alNoor->memberRoleNames()[$user->id]);
        $this->assertFalse($user->is_super_admin);

        // The list shows the account with its role and nursery.
        $this->get(route('platform.users.index'))->assertOk()
            ->assertSee('New Account')->assertSee('new@x.test')->assertSee('Al Noor')->assertSee('Teacher');

        // It can be filtered to one nursery.
        $this->get(route('platform.users.index', ['nursery' => $this->alHaqq->id]))->assertOk()->assertDontSee('new@x.test');
    }

    public function test_one_account_holds_a_different_role_in_each_nursery(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('platform.users.store'), $this->payload([
            $this->membership($this->alNoor->id, 'Admin'),
            $this->membership($this->alHaqq->id, 'Teacher'),
        ]))->assertRedirect();

        $user = User::allTenants()->where('email', 'new@x.test')->firstOrFail();

        $this->assertSame('Admin', $this->alNoor->memberRoleNames()[$user->id]);
        $this->assertSame('Teacher', $this->alHaqq->memberRoleNames()[$user->id]);
        $this->assertEqualsCanonicalizing([$this->alNoor->id, $this->alHaqq->id], app(NurseryMembership::class)->nurseryIds($user)->all());
    }

    public function test_a_role_of_another_nursery_or_a_repeated_nursery_is_rejected(): void
    {
        Role::create(['name' => 'Outsider', 'guard_name' => 'web', 'tenant_id' => $this->alHaqq->id]);

        $this->actingAs($this->owner);

        // A role that only exists in another nursery.
        $this->post(route('platform.users.store'), $this->payload([$this->membership($this->alNoor->id, 'Outsider')]))
            ->assertSessionHasErrors('memberships.0.role');

        // The same nursery twice.
        $this->post(route('platform.users.store'), $this->payload([
            $this->membership($this->alNoor->id, 'Teacher'), $this->membership($this->alNoor->id, 'Nurse'),
        ]))->assertSessionHasErrors('memberships.1.tenant_id');

        $this->assertSame(0, User::allTenants()->where('email', 'new@x.test')->count());
    }

    public function test_the_owner_moves_changes_and_removes_an_account(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('platform.users.store'), $this->payload([$this->membership($this->alNoor->id, 'Teacher')]))->assertRedirect();
        $user = User::allTenants()->where('email', 'new@x.test')->firstOrFail();

        // Out of Al Noor, into Al Haqq as an Accountant — and suspended, with a new password.
        $this->put(route('platform.users.update', $user), [
            'name' => 'Renamed', 'email' => 'new@x.test', 'is_active' => false,
            'password' => 'Changed123!', 'password_confirmation' => 'Changed123!',
            'memberships' => [$this->membership($this->alHaqq->id, 'Accountant')],
        ])->assertRedirect(route('platform.users.index'));

        $user = $user->fresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame('Al Haqq', $user->tenant->name);
        $this->assertSame('Accountant', $this->alHaqq->memberRoleNames()[$user->id]);
        $this->assertArrayNotHasKey($user->id, $this->alNoor->memberRoleNames()->all());
        $this->assertFalse($user->is_active);

        // A suspended account is closed out on its next request.
        $this->actingAs($user);
        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->actingAs($this->owner);
        $this->delete(route('platform.users.destroy', $user))->assertRedirect();
        $this->assertSame(0, User::allTenants()->whereKey($user->id)->count());
    }

    public function test_an_account_is_never_duplicated_under_one_email(): void
    {
        $free = User::create(['name' => 'Free', 'email' => 'free@x.test', 'password' => 'password', 'email_verified_at' => now()]);

        $this->actingAs($this->owner);

        // The free account is filled in: same account, its own name kept.
        $this->post(route('platform.users.store'), [
            'email' => 'free@x.test', 'memberships' => [$this->membership($this->alHaqq->id, 'Admin')],
        ])->assertRedirect();

        $this->assertSame(1, User::allTenants()->where('email', 'free@x.test')->count());
        $this->assertSame($this->alHaqq->id, $free->fresh()->tenant_id);
        $this->assertSame('Free', $free->fresh()->name);
        $this->assertSame('Admin', $this->alHaqq->memberRoleNames()[$free->id]);

        // Adding again under that email fills the same account in further; no second account, name untouched.
        $this->post(route('platform.users.store'), $this->payload(
            [$this->membership($this->alNoor->id, 'Teacher')], ['email' => 'free@x.test', 'name' => 'Duplicate'],
        ))->assertRedirect();

        $this->assertSame(1, User::allTenants()->where('email', 'free@x.test')->count());
        $this->assertSame('Free', $free->fresh()->name);
        $this->assertSame('Teacher', $this->alNoor->memberRoleNames()[$free->id]);

        // But an account can't be edited onto another account's email.
        $other = User::allTenants()->where('email', 'new@x.test')->first() ?? User::create([
            'name' => 'Other', 'email' => 'other@x.test', 'password' => 'password', 'email_verified_at' => now(),
        ]);
        $this->put(route('platform.users.update', $other), ['name' => 'Other', 'email' => 'free@x.test', 'memberships' => []])
            ->assertSessionHasErrors('email');
    }

    public function test_the_owner_can_appoint_another_platform_supervisor_but_not_lock_themselves_out(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('platform.users.store'), $this->payload([], [
            'name' => 'Second Owner', 'email' => 'second@platform.test', 'is_super_admin' => true,
        ]))->assertRedirect();

        $second = User::allTenants()->where('email', 'second@platform.test')->firstOrFail();
        $this->assertTrue($second->is_super_admin);
        $this->assertNull($second->tenant_id);

        // The signed-in owner cannot be suspended, demoted or deleted from their own session.
        $this->put(route('platform.users.update', $this->owner), [
            'name' => 'Owner', 'email' => $this->owner->email, 'is_active' => false, 'is_super_admin' => false, 'memberships' => [],
        ])->assertRedirect();

        $this->assertTrue($this->owner->fresh()->is_active);
        $this->assertTrue($this->owner->fresh()->is_super_admin);
        $this->delete(route('platform.users.destroy', $this->owner))->assertSessionHas('error');
        $this->assertNotNull($this->owner->fresh());
    }

    public function test_nursery_admins_cannot_reach_the_platform_users_page(): void
    {
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin@alnoor.test', 'password' => 'password',
            'email_verified_at' => now(), 'tenant_id' => $this->alNoor->id,
        ]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->alNoor->id);
        $admin->assignRole('Admin');

        $this->actingAs($admin);
        $this->get(route('platform.users.index'))->assertForbidden();
        $this->post(route('platform.users.store'), $this->payload([$this->membership($this->alNoor->id, 'Teacher')]))->assertForbidden();
    }
}
