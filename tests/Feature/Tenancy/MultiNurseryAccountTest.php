<?php

namespace Tests\Feature\Tenancy;

use App\Models\Expense;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** One email, several nurseries: where it signs in, what it may switch to, and that each nursery's data stays its own. */
class MultiNurseryAccountTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $alNoor;

    private Tenant $alHaqq;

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
    }

    /** An account that manages Al Noor and teaches in Al Haqq. */
    private function accountInBoth(array $roles = ['alnoor' => 'Admin', 'alhaqq' => 'Teacher']): User
    {
        $user = User::create([
            'name' => 'Dual', 'email' => 'dual@x.test', 'password' => 'password',
            'email_verified_at' => now(), 'tenant_id' => null,
        ]);

        foreach ($roles as $slug => $role) {
            app(NurseryMembership::class)->assign($user, Tenant::where('slug', $slug)->firstOrFail()->id, $role);
        }

        return $user->fresh();
    }

    /** A record that belongs to one nursery alone, the way every nursery's records do. */
    private function expenseIn(Tenant $tenant, string $number): Expense
    {
        $branch = $tenant->branches()->create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]);
        $recorder = User::create([
            'name' => 'Recorder ' . $number, 'email' => 'recorder-' . $number . '@x.test', 'password' => 'password',
            'email_verified_at' => now(), 'tenant_id' => $tenant->id, 'branch_id' => $branch->id,
        ]);

        return app(TenantContext::class)->runFor($tenant, $branch, fn () => Expense::create([
            'number' => $number, 'category' => 'supplies', 'amount' => 100, 'expense_date' => '2026-12-08',
            'paid_to' => 'Store', 'payment_method' => 'cash', 'recorded_by' => $recorder->id, 'tenant_id' => $tenant->id,
        ]));
    }

    /** What the signed-in account's queries reach right now, with the tenant scopes applied. */
    private function visibleExpenseNumbers(): array
    {
        return Expense::query()->orderBy('number')->pluck('number')->all();
    }

    public function test_login_asks_which_nursery_when_the_account_is_in_several(): void
    {
        $this->accountInBoth();

        $this->post('/login', ['email' => 'dual@x.test', 'password' => 'password'])
            ->assertRedirect(route('nursery.select'));

        $this->get(route('nursery.select'))->assertOk()->assertSee('Al Noor')->assertSee('Al Haqq');
    }

    public function test_login_goes_straight_in_when_the_account_is_in_one_nursery(): void
    {
        $this->accountInBoth(['alnoor' => 'Admin']);

        $this->post('/login', ['email' => 'dual@x.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_switching_nursery_changes_the_data_and_the_role(): void
    {
        $user = $this->accountInBoth();
        $this->expenseIn($this->alNoor, 'EXP-NOOR');
        $this->expenseIn($this->alHaqq, 'EXP-HAQQ');

        $this->actingAs($user);

        // Several nurseries: no page until one is chosen, not even by typing a URL.
        $this->get('/admin/children')->assertRedirect(route('nursery.select'));
        $this->post(route('nursery.switch'), ['nursery_id' => $this->alNoor->id])->assertRedirect(route('dashboard', absolute: false));

        $this->get('/dashboard')->assertOk();
        $this->assertSame(['EXP-NOOR'], $this->visibleExpenseNumbers());

        // A manager in Al Noor: the staff page is theirs.
        $this->get(route('admin.users.index'))->assertOk();
        $this->assertTrue($user->hasRole('Admin'));

        $this->post(route('nursery.switch'), ['nursery_id' => $this->alHaqq->id])->assertRedirect(route('dashboard', absolute: false));

        // The next request, like every real one, loads the account afresh.
        $this->actingAs($user->fresh());

        // A teacher in Al Haqq: only that nursery's records, and no staff page.
        $this->get('/dashboard')->assertOk();
        $this->assertSame(['EXP-HAQQ'], $this->visibleExpenseNumbers());
        // Read afresh: the account loaded earlier still carries its Al Noor roles in memory.
        $this->assertTrue($user->fresh()->hasRole('Teacher'));
        $this->assertFalse($user->fresh()->hasRole('Admin'));
        $this->get(route('admin.users.index'))->assertForbidden();

        // The user menu offers both, and the account's home did not move.
        $this->get('/dashboard')->assertOk()->assertSee('Al Noor')->assertSee('Al Haqq');
        $this->assertSame($this->alNoor->id, $user->fresh()->tenant_id);
    }

    public function test_an_account_cannot_switch_to_a_nursery_it_is_not_in(): void
    {
        $user = $this->accountInBoth(['alnoor' => 'Admin']);
        $stranger = Tenant::create(['name' => 'Stranger', 'slug' => 'stranger', 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);

        $this->actingAs($user);
        $this->post(route('nursery.switch'), ['nursery_id' => $stranger->id])->assertForbidden();
        $this->post(route('nursery.switch'), ['nursery_id' => $this->alHaqq->id])->assertForbidden();

        // And the other nursery's records never show up while it stays in its own.
        $this->expenseIn($this->alHaqq, 'EXP-HAQQ');
        $this->get('/dashboard')->assertOk();
        $this->assertSame([], $this->visibleExpenseNumbers());
    }

    public function test_a_suspended_nursery_falls_back_to_another_open_one(): void
    {
        $user = $this->accountInBoth();
        $this->alNoor->update(['is_active' => false]);

        $this->actingAs($user);
        $this->post(route('nursery.switch'), ['nursery_id' => $this->alNoor->id])->assertForbidden();

        // No choice made: it lands in the nursery that is still open.
        $this->get('/dashboard')->assertOk();
        $this->assertSame($this->alHaqq->id, app(TenantContext::class)->tenantId());
    }

    public function test_a_nursery_admin_cannot_change_an_account_that_sits_in_another_nursery(): void
    {
        $dual = $this->accountInBoth();
        $admin = User::create([
            'name' => 'Noor Admin', 'email' => 'admin@alnoor.test', 'password' => 'password',
            'email_verified_at' => now(), 'tenant_id' => $this->alNoor->id,
        ]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->alNoor->id);
        $admin->assignRole('Admin');

        // The account is listed in Al Noor, but only the platform owner may change it.
        $this->actingAs($admin);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('dual@x.test');
        $this->get(route('admin.users.edit', $dual))->assertForbidden();
        $this->delete(route('admin.users.destroy', $dual))->assertForbidden();

        $this->assertNotNull($dual->fresh());
        $this->assertEqualsCanonicalizing([$this->alNoor->id, $this->alHaqq->id], app(NurseryMembership::class)->nurseryIds($dual)->all());
    }
}
