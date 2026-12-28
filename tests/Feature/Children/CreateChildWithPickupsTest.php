<?php

namespace Tests\Feature\Children;

use App\Models\AuthorizedPickup;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\Stage;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** Pickup people typed in on the new-child form are saved with the child, and nothing half-saves. */
class CreateChildWithPickupsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private int $stageId;

    private int $classroomId;

    private int $parentId;

    protected function setUp(): void
    {
        parent::setUp();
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

        $parent = User::create(['name' => 'Parent', 'email' => 'parent@alnoor.test', 'password' => 'password']);
        app(NurseryMembership::class)->assign($parent, $this->tenant->id, 'Parent');

        [$this->stageId, $this->classroomId, $this->parentId] = app(TenantContext::class)->runFor($this->tenant, $branch, function () use ($parent) {
            $stage = Stage::create(['name' => 'KG1', 'slug' => 'kg1', 'age_from' => 3, 'age_to' => 4, 'is_active' => true]);
            $classroom = Classroom::create(['name' => 'A', 'stage_id' => $stage->id, 'is_active' => true]);

            return [$stage->id, $classroom->id, $parent->id];
        });
    }

    private function childData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Layla Ahmed', 'birth_date' => '2022-04-01', 'gender' => 'female',
            'parent_id' => $this->parentId, 'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId,
            'enrollment_date' => '2026-12-28', 'status' => 'active',
        ], $overrides);
    }

    public function test_pickup_people_are_saved_with_the_child_and_blank_rows_are_dropped(): void
    {
        $this->actingAs($this->admin)->from(route('admin.children.create'))
            ->post(route('admin.children.store'), $this->childData(['pickups' => [
                ['name' => 'Khaled Adel', 'relation' => 'أم', 'phone' => '01129724550'],
                ['name' => null, 'relation' => null],
                ['name' => 'Salma Samir', 'relation' => 'جدة'],
            ]]))
            ->assertRedirect(route('admin.children.index'));

        $child = Child::where('name', 'Layla Ahmed')->firstOrFail();

        $this->assertSame(
            [['Khaled Adel', 'أم', '01129724550'], ['Salma Samir', 'جدة', null]],
            $child->authorizedPickups()->orderBy('id')->get()
                ->map(fn (AuthorizedPickup $pickup) => [$pickup->name, $pickup->relation, $pickup->phone])
                ->all(),
        );
    }

    public function test_a_pickup_without_a_relation_fails_and_saves_nothing(): void
    {
        $this->actingAs($this->admin)->from(route('admin.children.create'))
            // Row 0 was removed on the page, so the row the user typed in is still row 3 when it fails.
            ->post(route('admin.children.store'), $this->childData(['pickups' => [
                3 => ['name' => 'Khaled Adel', 'relation' => null, 'phone' => '01129724550'],
            ]]))
            ->assertRedirect(route('admin.children.create'))
            ->assertSessionHasErrors('pickups.3.relation');

        $this->get(route('admin.children.create'))->assertOk()
            ->assertSee('name="pickups[3][name]"', false)
            ->assertSee('value="Khaled Adel"', false)
            ->assertSee('درجة القرابة مطلوبة');

        $this->assertSame(0, Child::count());
        $this->assertSame(0, AuthorizedPickup::count());
    }

    public function test_a_child_can_be_created_without_pickup_people(): void
    {
        $this->actingAs($this->admin)->from(route('admin.children.create'))
            ->post(route('admin.children.store'), $this->childData())
            ->assertRedirect(route('admin.children.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, AuthorizedPickup::count());
    }
}
