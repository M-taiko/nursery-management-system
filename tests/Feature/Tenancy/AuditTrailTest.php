<?php

namespace Tests\Feature\Tenancy;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\NurseryMembership;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** The audit trail: a nursery's staff read their own nursery, the platform owner reads every nursery at once. */
class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $alNoor;

    private Tenant $alHaqq;

    private User $noorAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolesAndPermissionsSeeder::class)->seedPermissions();

        foreach (['Al Noor' => 'alnoor', 'Al Haqq' => 'alhaqq'] as $name => $slug) {
            $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
            app(RolesAndPermissionsSeeder::class)->seedRolesFor($tenant);
        }

        $this->alNoor = Tenant::where('slug', 'alnoor')->firstOrFail();
        $this->alHaqq = Tenant::where('slug', 'alhaqq')->firstOrFail();

        $this->owner = User::create([
            'name' => 'Owner', 'email' => 'owner@x.test', 'password' => 'password',
            'email_verified_at' => now(), 'is_super_admin' => true, 'tenant_id' => null,
        ]);

        $this->noorAdmin = $this->staffIn($this->alNoor, 'Admin', 'Noor Admin', 'admin@noor.test');
    }

    private function staffIn(Tenant $nursery, string $role, string $name, string $email): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'email_verified_at' => now()]);
        app(NurseryMembership::class)->assign($user, $nursery->id, $role);

        return $user;
    }

    public function test_the_owner_reads_every_nursery_and_the_nursery_admin_reads_their_own(): void
    {
        $this->actingAs($this->owner);
        app(NurseryMembership::class)->assign($this->staffIn($this->alHaqq, 'Teacher', 'Sara', 'sara@x.test'), $this->alNoor->id, 'Admin');

        // The owner, standing outside every nursery, sees both acts with the nursery each belongs to.
        $this->get(route('admin.audit.index'))->assertOk()
            ->assertSee('Al Noor')->assertSee('Al Haqq')
            ->assertSee('أُعطي Sara دور «Admin»')->assertSee('أُعطي Sara دور «Teacher»');

        $this->get(route('admin.audit.index', ['nursery' => $this->alHaqq->id]))->assertOk()
            ->assertSee('Al Haqq')->assertSee('أُعطي Sara دور «Teacher»')->assertDontSee('أُعطي Sara دور «Admin»');

        // A nursery admin reads their nursery alone, and no picker to look past it.
        $this->actingAs($this->noorAdmin->fresh());
        $this->get(route('admin.audit.index'))->assertOk()
            ->assertSee('أُعطي Sara دور «Admin»')->assertDontSee('أُعطي Sara دور «Teacher»')
            ->assertDontSee('كل الحضانات');
    }

    public function test_creating_a_nursery_and_its_manager_is_on_the_trail(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('platform.nurseries.store'), [
            'nursery_name' => 'Al Salam', 'branch_name' => 'Main', 'email' => 'manager@salam.test',
            'name' => 'Salam Manager', 'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ])->assertRedirect();

        // A new manager is always named «المدير», whatever the form offered.
        $this->get(route('admin.audit.index'))->assertOk()
            ->assertSee('Al Salam')->assertSee('أُعطي المدير دور «Admin»');
    }

    public function test_a_changed_password_is_noted_by_name_and_never_written_down(): void
    {
        $this->actingAs($this->owner);
        $sara = $this->staffIn($this->alNoor, 'Teacher', 'Sara', 'sara@x.test');

        $this->put(route('platform.users.update', $sara->fresh()), [
            'name' => 'Sara', 'email' => 'sara@x.test', 'memberships' => [['tenant_id' => $this->alNoor->id, 'role' => 'Teacher']],
            'password' => 'FreshSecret123!', 'password_confirmation' => 'FreshSecret123!',
        ])->assertRedirect();

        $this->get(route('admin.audit.index'))->assertOk()->assertSee('تغيير كلمة مرور Sara');
        $this->assertSame(0, AuditLog::query()->where('old_values', 'like', '%Secret%')->orWhere('new_values', 'like', '%Secret%')->count());
    }

    public function test_only_admins_and_the_owner_read_the_trail(): void
    {
        $this->actingAs($this->staffIn($this->alNoor, 'Teacher', 'Teach', 'teach@x.test'));
        $this->get(route('admin.audit.index'))->assertForbidden();
    }
}
