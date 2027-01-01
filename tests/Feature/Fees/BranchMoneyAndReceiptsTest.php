<?php

namespace Tests\Feature\Fees;

use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\Classroom;
use App\Models\FeeInvoice;
use App\Models\FeePlan;
use App\Models\Payment;
use App\Models\Voucher;
use App\Services\Collections;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

class BranchMoneyAndReceiptsTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
    }

    public function test_a_branch_counts_only_the_money_of_its_own_invoices(): void
    {
        $first = $this->tenant->branches()->first();
        $second = $this->tenant->branches()->create(['name' => 'Second', 'code' => 'SEC', 'is_active' => true]);
        $other = app(TenantContext::class)->runFor($this->tenant, $second, fn () => Classroom::create(['name' => 'B', 'stage_id' => $this->stageId, 'is_active' => true, 'branch_id' => $second->id]));
        Classroom::allTenants()->whereKey($this->classroomId)->update(['branch_id' => $first->id]);

        foreach ([[$this->classroomId, 100], [$other->id, 900]] as [$classroom, $amount]) {
            $invoice = $this->invoice($amount, $classroom);
            $this->inNursery(fn () => Payment::create(['receipt_number' => Payment::generateReceiptNumber(), 'fee_invoice_id' => $invoice->id, 'amount' => $amount,
                'payment_method' => 'cash', 'payment_date' => '2026-12-01', 'received_by' => $this->admin->id]));
        }

        $received = fn ($branch) => app(TenantContext::class)->runFor($this->tenant, $branch, fn () => Collections::receivedBetween('2026-01-01', '2026-12-31'));

        $this->assertSame([100.0, 900.0, 1000.0], [$received($first), $received($second), $received(null)]);
    }

    public function test_a_receipt_against_an_invoice_settles_it_and_removing_it_takes_the_money_back(): void
    {
        $invoice = $this->invoice(500, $this->classroomId);
        $receipt = ['type' => 'receipt', 'voucher_date' => '2026-12-01', 'party_name' => 'Grandfather', 'payment_method' => 'cash', 'fee_invoice_id' => $invoice->id];

        $this->actingAs($this->admin)->post(route('admin.vouchers.store'), $receipt + ['amount' => '600'])->assertSessionHasErrors('amount');
        $this->post(route('admin.vouchers.store'), $receipt + ['amount' => '500'])->assertSessionHasNoErrors();

        $voucher = Voucher::allTenants()->sole();
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('Grandfather', $voucher->party_name);

        $this->delete(route('admin.vouchers.destroy', $voucher))->assertSessionHas('success');
        $this->assertSame('pending', $invoice->fresh()->status);
        $this->assertSame(500.0, $invoice->fresh()->remaining_amount);
    }

    public function test_a_subscription_past_its_end_is_listed_as_expired(): void
    {
        $this->inNursery(function () {
            $plan = FeePlan::create(['name' => 'Monthly', 'amount' => 100, 'frequency' => 'monthly']);
            ChildSubscription::create(['child_id' => $this->child($this->classroomId)->id, 'fee_plan_id' => $plan->id, 'start_date' => '2020-01-01', 'end_date' => '2020-02-01', 'status' => 'active']);

            $this->assertSame(0, ChildSubscription::current()->count());
            $this->assertSame('expired', ChildSubscription::first()->shown_status);
        });

        $this->actingAs($this->admin)->get(route('admin.subscriptions.index', ['status' => 'expired']))->assertSee('Omar');
        $this->get(route('admin.subscriptions.index', ['status' => 'active']))->assertDontSee('Omar');
    }

    private function inNursery(callable $callback): mixed
    {
        return app(TenantContext::class)->runFor($this->tenant, null, $callback);
    }

    private function child(int $classroomId): Child
    {
        return Child::create(['name' => 'Omar', 'birth_date' => '2022-04-01', 'gender' => 'male', 'parent_id' => $this->parent->id, 'stage_id' => $this->stageId,
            'classroom_id' => $classroomId, 'enrollment_date' => '2026-09-01', 'status' => 'active']);
    }

    private function invoice(int $total, int $classroomId): FeeInvoice
    {
        return $this->inNursery(fn () => FeeInvoice::create(['invoice_number' => FeeInvoice::generateInvoiceNumber(), 'child_id' => $this->child($classroomId)->id,
            'amount' => $total, 'discount' => 0, 'total' => $total, 'due_date' => '2026-12-31', 'status' => 'pending']));
    }
}
