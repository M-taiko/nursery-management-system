<?php

namespace Tests\Feature\Fees;

use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\FeeInvoice;
use App\Models\FeePlan;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

/** The monthly run bills every active subscription of every nursery once, and names the children it could not bill. */
class MonthlyInvoiceGenerationTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpNursery();
    }

    public function test_the_run_bills_each_active_subscription_once_and_reports_children_without_one(): void
    {
        $plan = $this->plan('Monthly full day', 1500);

        $this->child('Layla Adel');
        $omar = $this->child('Omar Adel', $plan);
        $this->child('Sara Adel', status: 'inactive');
        $this->child('Karim Adel', $plan, subscriptionStatus: 'paused');

        $period = now()->format('Y-m');

        $this->artisan('fees:generate-monthly')
            ->expectsOutputToContain('Al Noor: 1 invoices created, 0 subscriptions skipped, 2 active children without a subscription')
            ->assertSuccessful();

        $invoice = FeeInvoice::withoutGlobalScopes()->where('period', $period)->firstOrFail();

        $this->assertSame(1, FeeInvoice::withoutGlobalScopes()->where('period', $period)->count());
        $this->assertSame($omar->id, $invoice->child_id);
        $this->assertSame('1500.00', $invoice->total);

        $this->artisan('fees:generate-monthly')
            ->expectsOutputToContain('Al Noor: 0 invoices created, 1 subscriptions skipped, 2 active children without a subscription')
            ->assertSuccessful();

        $this->assertSame(1, FeeInvoice::withoutGlobalScopes()->where('period', $period)->count());
    }

    public function test_a_month_is_rejected_unless_written_as_year_and_month(): void
    {
        $this->artisan('fees:generate-monthly', ['--month' => 'December'])->assertFailed();
    }

    private function plan(string $name, int $amount): FeePlan
    {
        return app(TenantContext::class)->runFor($this->tenant, null, fn () => FeePlan::create([
            'name' => $name, 'stage_id' => $this->stageId, 'amount' => $amount, 'frequency' => 'monthly',
        ]));
    }

    /** A child in the nursery's classroom, optionally on one of the plans. */
    private function child(string $name, ?FeePlan $plan = null, string $status = 'active', string $subscriptionStatus = 'active'): Child
    {
        return app(TenantContext::class)->runFor($this->tenant, null, function () use ($name, $plan, $status, $subscriptionStatus) {
            $child = Child::create([
                'name' => $name, 'birth_date' => '2022-04-01', 'gender' => 'female', 'parent_id' => $this->parent->id,
                'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-09-01',
                'status' => $status,
            ]);

            if ($plan !== null) {
                ChildSubscription::create([
                    'child_id' => $child->id, 'fee_plan_id' => $plan->id, 'start_date' => '2026-09-01',
                    'status' => $subscriptionStatus,
                ]);
            }

            return $child;
        });
    }
}
