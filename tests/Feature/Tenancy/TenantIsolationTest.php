<?php

namespace Tests\Feature\Tenancy;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** A nursery's staff must never reach another nursery's records, nor act after deactivation. */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function nursery(string $name): array
    {
        app(RolesAndPermissionsSeeder::class)->seedPermissions();

        $tenant = Tenant::create(['name' => $name, 'slug' => $name, 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
        $branch = $tenant->branches()->create(['name' => 'المقر', 'code' => 'MAIN', 'is_active' => true]);

        $admin = $this->staff($tenant, $branch, 'admin@' . $name . '.test');

        app(RolesAndPermissionsSeeder::class)->seedRolesFor($tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
        $admin->assignRole('Admin');

        return [$tenant, $branch, $admin];
    }

    private function staff(Tenant $tenant, Branch $branch, string $email): User
    {
        return User::create([
            'name' => 'Staff ' . $email,
            'email' => $email,
            'password' => 'password',
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
        ]);
    }

    private function expense(Tenant $tenant, Branch $branch): Expense
    {
        // MySQL's auto-increment does not rewind with a rolled-back test: the recorder is a real account, never "id 1".
        $recorder = $this->staff($tenant, $branch, 'recorder@' . $tenant->slug . '.test');

        return app(TenantContext::class)->runFor($tenant, $branch, fn () => Expense::create([
            'number' => 'EXP-000001', 'category' => 'supplies', 'amount' => 100, 'expense_date' => '2026-12-08',
            'paid_to' => 'Store', 'payment_method' => 'cash', 'recorded_by' => $recorder->id, 'tenant_id' => $tenant->id,
        ]));
    }

    public function test_route_bound_records_of_another_nursery_are_not_found(): void
    {
        [$otherTenant, $otherBranch] = $this->nursery('other');
        [, , $admin] = $this->nursery('own');

        $expense = $this->expense($otherTenant, $otherBranch);
        $foreignStaff = $this->staff($otherTenant, $otherBranch, 'staff@other.test');

        $this->actingAs($admin);

        $this->get('/admin/expenses/' . $expense->id . '/edit')->assertNotFound();
        $this->get('/admin/users/' . $foreignStaff->id . '/edit')->assertNotFound();
        $this->put('/admin/users/' . $foreignStaff->id, [])->assertNotFound();
        $this->delete('/admin/expenses/' . $expense->id)->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $foreignStaff->id, 'name' => 'Staff staff@other.test']);
        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'tenant_id' => $otherTenant->id]);
    }

    public function test_a_deactivated_account_with_a_live_session_is_signed_out(): void
    {
        [$tenant, $branch, $admin] = $this->nursery('own');
        $this->expense($tenant, $branch);
        $admin->forceFill(['is_active' => false])->save();

        $this->actingAs($admin)->get('/admin/expenses')->assertRedirect('/login');
        $this->assertGuest();
    }
}
