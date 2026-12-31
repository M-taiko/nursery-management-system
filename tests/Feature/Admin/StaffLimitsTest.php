<?php

namespace Tests\Feature\Admin;

use App\Models\Child;
use App\Models\FeeInvoice;
use App\Services\InvoicePdfRenderer;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

class StaffLimitsTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
    }

    public function test_only_who_manages_children_removes_a_pickup_person(): void
    {
        $pickup = $this->child()->authorizedPickups()->create(['name' => 'Aunt', 'relation' => 'Aunt', 'is_active' => true]);

        $this->actingAs($this->accountInNursery('driver@alnoor.test', 'Driver'))->delete(route('admin.pickups.destroy', $pickup))->assertForbidden();
        $this->assertNotSoftDeleted($pickup);

        $this->actingAs($this->admin)->delete(route('admin.pickups.destroy', $pickup))->assertSessionHas('success');
    }

    public function test_a_staff_page_without_a_permission_rule_is_closed(): void
    {
        Route::middleware(['web', 'auth', 'route-permission'])->get('/admin/forgotten', fn () => 'open')->name('admin.forgotten');

        $this->actingAs($this->accountInNursery('driver@alnoor.test', 'Driver'))->get('/admin/forgotten')->assertForbidden();
    }

    public function test_a_driver_reads_the_day_sheet_without_buttons_that_would_be_refused(): void
    {
        $this->child();

        $this->actingAs($this->accountInNursery('driver@alnoor.test', 'Driver'))->get(route('admin.attendance.index'))
            ->assertOk()->assertSee('Omar')->assertDontSee(route('admin.attendance.check-in'));
        $this->actingAs($this->admin)->get(route('admin.attendance.index'))->assertSee(route('admin.attendance.check-in'));
    }

    /** Any other font lacks Arabic and would print empty boxes. */
    public function test_the_invoice_pdf_embeds_the_arabic_font(): void
    {
        $pdf = app(TenantContext::class)->runFor($this->tenant, null, fn () => app(InvoicePdfRenderer::class)->render(FeeInvoice::create([
            'invoice_number' => 'INV-000001', 'child_id' => $this->child()->id, 'amount' => 10, 'discount' => 0, 'total' => 10, 'due_date' => '2026-12-01', 'status' => 'pending',
        ])));

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertMatchesRegularExpression('~/BaseFont /\w+\+Rubik~', $pdf);
    }

    private function child(): Child
    {
        return app(TenantContext::class)->runFor($this->tenant, null, fn () => Child::create([
            'name' => 'Omar', 'birth_date' => '2022-04-01', 'gender' => 'male', 'parent_id' => $this->parent->id, 'stage_id' => $this->stageId,
            'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-09-01', 'status' => 'active',
        ]));
    }
}
