<?php

namespace Tests\Feature\Tenancy;

use App\Models\Activity;
use App\Models\BusRoute;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\Classroom;
use App\Models\FeeInvoice;
use App\Models\Stage;
use App\Models\Tenant;
use App\Models\Trip;
use App\Notifications\ResetPasswordNotification;
use App\Support\AmountInWords;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

class BranchAndAccountBoundariesTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
    }

    public function test_a_child_and_an_activity_added_from_all_branches_sit_in_the_classrooms_branch(): void
    {
        $second = $this->tenant->branches()->create(['name' => 'Second', 'code' => 'SEC', 'is_active' => true]);
        $headOffice = $this->accountInNursery('hq@alnoor.test', 'Admin');

        // The classroom first belongs to no branch, then is placed in the second one.
        $this->actingAs($headOffice)->get(route('admin.classrooms.create'))->assertOk()->assertSee('name="branch_id"', escape: false);
        $form = ['name' => 'B', 'stage_id' => $this->stageId, 'capacity' => 20, 'is_active' => '1'];
        $this->post(route('admin.classrooms.store'), $form)->assertSessionHasNoErrors();
        $classroom = Classroom::allTenants()->where('name', 'B')->sole();
        $this->put(route('admin.classrooms.update', $classroom), $form + ['branch_id' => $second->id])->assertSessionHasNoErrors();

        $this->actingAs($headOffice)->post(route('admin.children.store'), [
            'name' => 'Omar', 'birth_date' => '2022-04-01', 'gender' => 'male', 'parent_id' => $this->parent->id, 'stage_id' => $this->stageId,
            'classroom_id' => $classroom->id, 'enrollment_date' => '2026-09-01', 'status' => 'active',
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.activities.store'), ['classroom_id' => $classroom->id, 'activity_date' => '2026-12-01', 'title' => 'Paint'])->assertSessionHasNoErrors();

        $child = Child::allTenants()->sole();
        $this->assertSame($second->id, $child->branch_id);
        $this->assertSame($second->id, Activity::allTenants()->sole()->branch_id);

        // Moved to the first branch, the child's older invoice stays readable in the second.
        app(TenantContext::class)->runFor($this->tenant, null, fn () => FeeInvoice::create([
            'invoice_number' => 'INV-000001', 'child_id' => $child->id, 'amount' => 10, 'discount' => 0, 'total' => 10, 'due_date' => '2026-12-01', 'status' => 'pending',
        ]));
        $first = $this->admin->branch_id;
        Classroom::allTenants()->whereKey($this->classroomId)->update(['branch_id' => $first]);
        $child->fresh()->update(['classroom_id' => $this->classroomId]);
        $this->assertSame($first, $child->fresh()->branch_id);

        $headOffice->update(['branch_id' => $second->id]);
        $this->actingAs($headOffice->fresh())->get(route('admin.fees.index'))->assertOk()->assertSee('Omar');
    }

    public function test_a_nursery_cannot_take_over_an_account_that_also_works_elsewhere(): void
    {
        $shared = $this->accountInOtherNursery('boss@elsewhere.test', 'Admin');
        app(NurseryMembership::class)->assign($shared, $this->tenant->id, 'Parent');
        $password = $shared->fresh()->password;

        $this->actingAs($this->admin)->post(route('admin.parents.reset-password', $shared))->assertSessionHas('error');
        $this->put(route('admin.parents.update', $shared), ['name' => 'X', 'phone' => '01099999999', 'email' => 'mine@evil.test'])->assertSessionHas('error');

        $this->assertSame($password, $shared->fresh()->password);
        $this->assertSame('boss@elsewhere.test', $shared->fresh()->email);
    }

    public function test_another_nurserys_bus_stop_and_trip_passenger_are_out_of_reach(): void
    {
        $this->accountInOtherNursery('boss@elsewhere.test', 'Admin');
        $other = Tenant::findOrFail($this->otherTenantId);
        $branch = $other->branches()->create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]);

        [$stop, $passenger] = app(TenantContext::class)->runFor($other, $branch, function () use ($branch) {
            $stage = Stage::create(['name' => 'KG', 'slug' => 'kg-other', 'age_from' => 3, 'age_to' => 4, 'is_active' => true]);
            $classroom = Classroom::create(['name' => 'Z', 'stage_id' => $stage->id, 'is_active' => true, 'branch_id' => $branch->id]);
            $child = Child::create(['name' => 'Theirs', 'birth_date' => '2022-04-01', 'gender' => 'male', 'parent_id' => $this->parent->id,
                'stage_id' => $stage->id, 'classroom_id' => $classroom->id, 'enrollment_date' => '2026-09-01', 'status' => 'active']);
            $route = BusRoute::create(['name' => 'North', 'vehicle_plate' => 'A1', 'capacity' => 10, 'is_active' => true]);
            $trip = Trip::create(['bus_route_id' => $route->id, 'trip_date' => '2026-12-01', 'direction' => 'morning', 'status' => 'scheduled']);

            return [$route->stops()->create(['name' => 'S', 'stop_order' => 1]), $trip->passengers()->create(['child_id' => $child->id, 'status' => 'waiting'])];
        });

        $this->actingAs($this->admin)->delete(route('admin.routes.stops.destroy', $stop))->assertNotFound();
        $this->put(route('admin.trips.passengers.mark', $passenger), ['action' => 'picked'])->assertNotFound();

        $this->assertModelExists($stop);
        $this->assertSame('waiting', $passenger->fresh()->status);
    }

    public function test_a_phone_is_recognised_however_it_was_stored(): void
    {
        $this->parent->update(['phone' => '+20 100 123 4567', 'password' => Hash::make('parent-pass-1')]);

        $this->actingAs($this->admin)->patch(route('profile.update'), ['name' => 'Admin', 'email' => 'admin@alnoor.test', 'phone' => '01001234567'])
            ->assertSessionHasErrors('phone');
        $this->post(route('logout'));

        $this->post(route('login'), ['email' => '0100-123-4567', 'password' => 'parent-pass-1']);
        $this->assertAuthenticatedAs($this->parent->fresh());
    }

    public function test_the_gate_opens_after_a_child_seen_today_is_archived(): void
    {
        $child = app(TenantContext::class)->runFor($this->tenant, null, function () {
            $child = Child::create(['name' => 'Omar', 'birth_date' => '2022-04-01', 'gender' => 'male', 'parent_id' => $this->parent->id,
                'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-09-01', 'status' => 'active']);
            ChildAttendance::create(['child_id' => $child->id, 'attendance_date' => today()->toDateString(), 'status' => 'present', 'check_in_at' => now()]);

            return $child;
        });

        $this->actingAs($this->admin)->delete(route('admin.children.destroy', $child));
        $this->get(route('admin.attendance.kiosk'))->assertOk()->assertSee('Omar');
    }

    public function test_a_mangled_filter_is_no_filter(): void
    {
        $this->actingAs($this->admin);

        foreach (['admin.children.index', 'admin.fees.index', 'admin.attendance.index', 'admin.subscriptions.index', 'admin.audit.index'] as $page) {
            $this->get(route($page).'?search[]=x&status[]=x&action[]=x')->assertOk();
        }
    }

    public function test_the_reset_mail_names_the_minutes_and_amounts_read_naturally(): void
    {
        $lines = implode(' ', (new ResetPasswordNotification('token'))->toMail($this->parent)->outroLines);

        $this->assertStringContainsString('60 دقيقة', $lines);
        $this->assertStringNotContainsString(':minutes', $lines);
        $this->assertSame('فقط ألفان جنيه مصري لا غير', AmountInWords::money('2000.00', 'EGP'));
        $this->assertSame('فقط مائتا ألف جنيه مصري لا غير', AmountInWords::money('200000', 'EGP'));
        $this->assertSame('فقط ألف وخمسمائة ريال سعودي وخمسون هللة لا غير', AmountInWords::money('1500.50', 'SAR'));
    }
}
