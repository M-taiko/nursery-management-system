<?php

namespace Tests\Feature\Admin;

use App\Models\BusRoute;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\DailyEvaluation;
use App\Models\FeeInvoice;
use App\Models\FeePlan;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\Trip;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

class RecordsStayConsistentTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    private Child $child;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
        $this->child = $this->inNursery(fn () => $this->makeChild('Layla Adel', $this->classroomId));
    }

    public function test_photo_consent_is_withdrawn_and_the_card_code_and_status_are_saved(): void
    {
        $this->child->update(['photo_consent' => true]);

        // The switch sends "0" when it is off.
        $this->actingAs($this->admin)->put(route('admin.children.update', $this->child), $this->childForm([
            'photo_consent' => '0', 'pickup_code' => 'abc12345', 'status' => 'withdrawn',
        ]))->assertSessionHasNoErrors();

        $child = $this->child->fresh();
        $this->assertFalse($child->photo_consent);
        $this->assertSame('ABC12345', $child->pickup_code);
        $this->assertSame('withdrawn', $child->status);

        $this->get(route('admin.children.edit', $child))->assertSee('<input type="hidden" name="photo_consent" value="0">', escape: false);
    }

    public function test_a_plan_is_switched_off(): void
    {
        $plan = $this->inNursery(fn () => FeePlan::create(['name' => 'Monthly', 'amount' => 100, 'frequency' => 'monthly', 'is_active' => true]));
        $form = ['name' => 'Monthly', 'amount' => '100', 'attendance_type' => 'full_day'];

        $this->actingAs($this->admin)->put(route('admin.fee-plans.update', $plan), $form + ['frequency' => 'monthly', 'is_active' => '0']);
        $this->assertFalse($plan->fresh()->is_active);

        $this->post(route('admin.fee-plans.store'), $form + ['frequency' => 'weekly'])->assertSessionHasErrors('frequency');
    }

    public function test_an_account_with_records_is_kept_and_one_without_is_deleted(): void
    {
        $accountant = $this->accountInNursery('accountant@alnoor.test', 'Accountant');
        $fresh = $this->accountInNursery('new@alnoor.test', 'Accountant');
        $this->actingAs($accountant)->post(route('admin.expenses.store'), [
            'category' => 'rent', 'amount' => '900', 'expense_date' => '2026-12-31', 'payment_method' => 'cash',
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $accountant))->assertSessionHas('error');
        $this->assertDatabaseCount('expenses', 1);
        $this->assertModelExists($accountant);

        $this->delete(route('admin.users.destroy', $fresh))->assertSessionHas('success');
        $this->assertModelMissing($fresh);
    }

    public function test_a_classroom_and_stage_with_children_stay_and_an_archived_child_keeps_its_invoice_readable(): void
    {
        $this->actingAs($this->admin);
        $this->delete(route('admin.classrooms.destroy', $this->classroomId))->assertSessionHas('error');
        $this->delete(route('admin.stages.destroy', $this->stageId))->assertSessionHas('error');

        $invoice = $this->inNursery(fn () => FeeInvoice::create([
            'invoice_number' => 'INV-000001', 'child_id' => $this->child->id, 'amount' => 10, 'discount' => 0, 'total' => 10, 'due_date' => '2026-12-01', 'status' => 'pending',
        ]));
        $this->delete(route('admin.children.destroy', $this->child))->assertSessionHas('success');

        foreach ([route('admin.fees.index'), route('admin.fees.show', $invoice), route('admin.fees.overdue'), route('admin.children.show', $this->child), route('dashboard')] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_a_second_trip_or_stop_or_evaluation_is_a_form_error_not_a_crash(): void
    {
        $this->actingAs($this->admin);
        $route = $this->inNursery(fn () => BusRoute::create(['name' => 'North', 'vehicle_plate' => 'A1', 'capacity' => 10, 'is_active' => true]));
        $trip = ['bus_route_id' => $route->id, 'trip_date' => '2026-12-31', 'direction' => 'morning'];

        $this->post(route('admin.trips.store'), $trip)->assertSessionHasNoErrors();
        $this->post(route('admin.trips.store'), $trip)->assertSessionHasErrors('trip_date');
        $this->assertSame(1, Trip::allTenants()->count());

        $this->post(route('admin.routes.stops.store', $route), ['name' => 'A', 'stop_order' => 1])->assertSessionHasNoErrors();
        $this->post(route('admin.routes.stops.store', $route), ['name' => 'B', 'stop_order' => 1])->assertSessionHasErrors('stop_order');

        [$teacher, $subject] = $this->teacher();
        $evaluation = [
            'child_id' => $this->child->id, 'subject_id' => $subject->id, 'evaluation_date' => '2026-12-31',
            'understanding_level' => 'good', 'class_performance' => 'good', 'behavior' => 'good', 'comprehension_percentage' => 80,
        ];
        $this->actingAs($teacher)->post(route('teacher.evaluations.store'), $evaluation)->assertSessionHasNoErrors();
        $this->post(route('teacher.evaluations.store'), $evaluation)->assertSessionHasErrors('evaluation_date');
        $this->put(route('teacher.evaluations.update', DailyEvaluation::allTenants()->sole()), $evaluation)->assertSessionHasNoErrors();
    }

    public function test_a_teacher_records_only_for_their_own_classrooms(): void
    {
        [$teacher] = $this->teacher();
        $stranger = $this->inNursery(fn () => $this->makeChild('Omar', Classroom::create(['name' => 'B', 'stage_id' => $this->stageId, 'is_active' => true])->id));

        $this->actingAs($teacher)->post(route('teacher.attendance.check-in'), ['child_id' => $stranger->id])->assertNotFound();
        $this->post(route('teacher.attendance.check-in'), ['child_id' => $this->child->id])->assertSessionHas('success');
    }

    public function test_two_nurseries_may_name_a_stage_the_same(): void
    {
        $other = Tenant::create(['name' => 'Other', 'slug' => 'other', 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
        app(TenantContext::class)->runFor($other, null, fn () => Stage::create(['name' => 'Tiny', 'slug' => 'tiny', 'age_from' => 1, 'age_to' => 2, 'is_active' => true]));

        $this->actingAs($this->admin)->post(route('admin.stages.store'), ['name' => 'Tiny', 'age_from' => 1, 'age_to' => 2, 'monthly_fee' => 10])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Stage::allTenants()->where('name', 'Tiny')->count());
    }

    public function test_the_pager_lists_only_pages_that_exist_and_keeps_the_filter(): void
    {
        $this->inNursery(fn () => collect(range(1, 16))->each(fn ($i) => $this->makeChild("Child {$i}", $this->classroomId)));

        $html = $this->actingAs($this->admin)->get(route('admin.children.index', ['search' => 'Child']))->assertOk()->getContent();

        $this->assertStringNotContainsString('page=0', $html);
        $this->assertStringNotContainsString('page=3', $html);
        $this->assertStringContainsString('search=Child&amp;page=2', $html);
    }

    public function test_only_management_changes_the_nurserys_language(): void
    {
        $this->actingAs($this->parent)->post(route('locale.switch'), ['locale' => 'en']);
        $this->assertSame('ar', $this->tenant->fresh()->locale);
        $this->assertSame('en', session('locale'));
    }

    private function inNursery(callable $callback): mixed
    {
        return app(TenantContext::class)->runFor($this->tenant, null, $callback);
    }

    private function makeChild(string $name, int $classroomId): Child
    {
        return Child::create(['name' => $name, 'classroom_id' => $classroomId, 'birth_date' => '2022-04-01', 'gender' => 'female', 'parent_id' => $this->parent->id,
            'stage_id' => $this->stageId, 'enrollment_date' => '2026-09-01', 'status' => 'active']);
    }

    private function childForm(array $changes): array
    {
        return $changes + ['name' => 'Layla Adel', 'birth_date' => '2022-04-01', 'gender' => 'female', 'parent_id' => $this->parent->id,
            'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-09-01', 'status' => 'active'];
    }

    /** @return array{0: User, 1: Subject} */
    private function teacher(): array
    {
        $teacher = $this->accountInNursery('teacher@alnoor.test', 'Teacher');
        $subject = $this->inNursery(fn () => Subject::create(['name' => 'Art', 'slug' => 'art', 'is_active' => true]));
        $teacher->teacherSubjects()->attach($subject->id, ['classroom_id' => $this->classroomId]);

        return [$teacher, $subject];
    }
}
