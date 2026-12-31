<?php

namespace Tests\Feature\Fees;

use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\Expense;
use App\Models\FeeInvoice;
use App\Models\FeeItem;
use App\Models\FeePlan;
use App\Models\PayrollPayment;
use App\Models\Voucher;
use App\Services\DashboardService;
use App\Services\FeeService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

class BillingRulesTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-31 10:00');
        $this->setUpNursery();
    }

    public function test_a_quarterly_plan_and_a_one_time_item_are_charged_once_for_what_they_cover(): void
    {
        $this->inNursery(function () {
            $child = $this->child();
            $subscription = $this->subscribe($child, 'quarterly', 3000);
            $subscription->items()->create(['fee_item_id' => $this->item('Registration', 'one_time')->id, 'amount' => 500]);
            $subscription->items()->create(['fee_item_id' => $this->item('Bus', 'monthly')->id, 'amount' => 200]);

            foreach (['2026-09', '2026-10', '2026-11', '2026-12'] as $period) {
                app(FeeService::class)->generateMonthlyInvoices($period);
            }

            $this->assertSame(
                ['2026-09' => '3700.00', '2026-10' => '200.00', '2026-11' => '200.00', '2026-12' => '3200.00'],
                FeeInvoice::orderBy('period')->pluck('total', 'period')->all(),
            );
        });
    }

    public function test_a_withdrawn_child_and_a_month_before_the_subscription_are_not_billed(): void
    {
        $this->inNursery(function () {
            $child = $this->child();
            $this->subscribe($child, 'monthly', 1000);

            $this->assertSame(0, app(FeeService::class)->generateMonthlyInvoices('2026-08')->created);

            $child->update(['status' => 'withdrawn']);
            $this->assertSame(0, app(FeeService::class)->generateMonthlyInvoices('2026-12')->created);
        });
    }

    public function test_a_payment_never_exceeds_what_remains_and_a_cancelled_invoice_takes_none(): void
    {
        $invoice = $this->invoice(1000, '2026-12-31');
        $pay = fn (string $amount) => $this->actingAs($this->admin)->post(route('admin.fees.payment'), [
            'fee_invoice_id' => $invoice->id, 'amount' => $amount, 'payment_method' => 'cash', 'payment_date' => '2026-12-31',
        ]);

        $pay('1000.01')->assertSessionHasErrors('amount');
        $pay('400')->assertSessionHasNoErrors();
        $this->assertSame('مدفوعة جزئياً', label($invoice->fresh()->status));
        $pay('600.01')->assertSessionHasErrors('amount');
        $pay('600')->assertSessionHasNoErrors();
        $this->assertSame('paid', $invoice->fresh()->status);

        $invoice = $this->invoice(1000, '2026-12-31');
        $invoice->update(['status' => 'cancelled']);
        $pay('100')->assertSessionHasErrors('amount');
        $this->assertSame('cancelled', $invoice->fresh()->status);
    }

    public function test_an_invoice_is_overdue_the_day_after_it_is_due_and_the_filter_finds_it(): void
    {
        $today = $this->invoice(1000, '2026-12-31');
        $late = $this->invoice(1000, '2026-12-30');

        $this->assertFalse($today->isOverdue());
        $this->assertTrue($late->isOverdue());

        $this->actingAs($this->admin)->get(route('admin.fees.index', ['status' => 'overdue']))
            ->assertSee($late->invoice_number)->assertDontSee($today->invoice_number);
    }

    public function test_a_discount_larger_than_the_amount_is_refused_and_an_empty_one_is_none(): void
    {
        $child = $this->inNursery(fn () => $this->child());
        $post = fn (string $discount) => $this->actingAs($this->admin)->post(route('admin.fees.store'), [
            'child_id' => $child->id, 'fee_plan_id' => '', 'amount' => '100', 'discount' => $discount, 'due_date' => '2026-12-31',
        ]);

        $post('150')->assertSessionHasErrors('discount');
        $post('')->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('100.00', FeeInvoice::allTenants()->sole()->total);
    }

    public function test_a_salary_is_paid_once_and_counts_as_money_spent(): void
    {
        $payroll = $this->inNursery(fn () => PayrollPayment::create([
            'user_id' => $this->admin->id, 'period' => '2026-12', 'base_salary' => 5000, 'net_salary' => 5000, 'status' => 'approved',
        ]));
        $pay = fn () => $this->actingAs($this->admin)->put(route('admin.payroll.pay', $payroll), ['paid_on' => '2026-12-31', 'payment_method' => 'cash']);

        $pay()->assertSessionHas('success');
        $pay()->assertSessionHas('error');

        $this->assertSame(1, Voucher::allTenants()->where('reference', 'PAYROLL-2026-12')->count());
        $this->get(route('admin.reports.finance'))->assertOk()->assertSee('5,000.00');
    }

    public function test_the_yearly_chart_names_twelve_different_months_on_the_31st(): void
    {
        $this->actingAs($this->admin);

        $labels = $this->inNursery(fn () => app(DashboardService::class)->getAdminDashboard()['money_labels']);

        $this->assertCount(12, array_unique($labels));
    }

    public function test_the_voucher_of_an_expense_follows_it(): void
    {
        $this->actingAs($this->admin);
        $form = ['category' => 'rent', 'amount' => '900', 'expense_date' => '2026-12-31', 'payment_method' => 'cash', 'paid_to' => 'Owner'];

        $this->post(route('admin.expenses.store'), $form);
        $expense = Expense::allTenants()->sole();
        $this->put(route('admin.expenses.update', $expense), ['amount' => '950'] + $form);
        $this->assertSame('950.00', Voucher::allTenants()->sole()->amount);

        $this->delete(route('admin.expenses.destroy', $expense));
        $this->assertSame(0, Voucher::allTenants()->count());
    }

    private function inNursery(callable $callback): mixed
    {
        return app(TenantContext::class)->runFor($this->tenant, null, $callback);
    }

    private function child(): Child
    {
        return Child::create([
            'name' => 'Layla Adel', 'birth_date' => '2022-04-01', 'gender' => 'female', 'parent_id' => $this->parent->id,
            'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-09-01', 'status' => 'active',
        ]);
    }

    private function subscribe(Child $child, string $frequency, int $amount): ChildSubscription
    {
        $plan = FeePlan::create(['name' => 'Plan', 'stage_id' => $this->stageId, 'amount' => $amount, 'frequency' => $frequency]);

        return ChildSubscription::create(['child_id' => $child->id, 'fee_plan_id' => $plan->id, 'start_date' => '2026-09-01', 'status' => 'active']);
    }

    private function item(string $name, string $frequency): FeeItem
    {
        return FeeItem::create(['name' => $name, 'kind' => 'other', 'frequency' => $frequency, 'amount' => 1, 'is_active' => true]);
    }

    private function invoice(int $total, string $due): FeeInvoice
    {
        return $this->inNursery(fn () => FeeInvoice::create([
            'invoice_number' => FeeInvoice::generateInvoiceNumber(), 'child_id' => $this->child()->id,
            'amount' => $total, 'discount' => 0, 'total' => $total, 'due_date' => $due, 'status' => 'pending',
        ]));
    }
}
