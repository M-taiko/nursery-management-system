<?php

namespace Tests\Feature\Fees;

use App\Models\Child;
use App\Models\FeeInvoice;
use App\Models\FeePlan;
use App\Models\Voucher;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

/** Invoices and vouchers as printable files, and the signed link a parent opens from WhatsApp. */
class InvoiceDocumentsTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    private FeeInvoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpNursery();

        $this->invoice = app(TenantContext::class)->runFor($this->tenant, null, function () {
            $plan = FeePlan::create(['name' => 'Monthly', 'stage_id' => $this->stageId, 'amount' => 1500, 'frequency' => 'monthly']);
            $child = Child::create([
                'name' => 'Layla Adel', 'birth_date' => '2022-04-01', 'gender' => 'female', 'parent_id' => $this->parent->id,
                'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-09-01', 'status' => 'active',
            ]);

            return FeeInvoice::create([
                'invoice_number' => FeeInvoice::generateInvoiceNumber(), 'child_id' => $child->id, 'fee_plan_id' => $plan->id,
                'period' => '2026-12', 'amount' => 1500, 'discount' => 0, 'total' => 1500, 'due_date' => '2026-12-31', 'status' => 'pending',
            ]);
        });
    }

    public function test_an_invoice_downloads_as_a_pdf(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.fees.pdf', $this->invoice));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertDownload($this->invoice->invoice_number.'.pdf');
        $this->assertStringStartsWith('%PDF', $response->streamedContent());
    }

    public function test_the_invoice_print_pages_render_for_the_admin_and_the_guardian(): void
    {
        $this->actingAs($this->admin)->get(route('admin.fees.print', $this->invoice))->assertOk()->assertSee($this->invoice->invoice_number);
        $this->actingAs($this->parent)->get(route('parent.invoices.print', $this->invoice))->assertOk()->assertSee($this->invoice->invoice_number);
    }

    public function test_a_guardian_opens_the_invoice_through_a_signed_link_without_an_account(): void
    {
        $link = URL::temporarySignedRoute('shared.invoices.show', now()->addDay(), ['invoice' => $this->invoice->id]);

        $this->get($link)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_an_unsigned_or_expired_link_is_refused(): void
    {
        $this->get(route('shared.invoices.show', ['invoice' => $this->invoice->id]))->assertForbidden();

        $expired = URL::temporarySignedRoute('shared.invoices.show', now()->subMinute(), ['invoice' => $this->invoice->id]);

        $this->get($expired)->assertForbidden();
    }

    public function test_a_cancelled_invoice_is_never_shared(): void
    {
        $this->invoice->update(['status' => 'cancelled']);

        $this->get(URL::temporarySignedRoute('shared.invoices.show', now()->addDay(), ['invoice' => $this->invoice->id]))->assertNotFound();
    }

    public function test_receipt_and_payment_vouchers_print(): void
    {
        $voucher = fn (string $type) => app(TenantContext::class)->runFor($this->tenant, null, fn () => Voucher::create([
            'number' => Voucher::generateNumber(), 'type' => $type, 'amount' => 1500, 'voucher_date' => '2026-12-20',
            'party_name' => 'Hoda Adel', 'payment_method' => 'cash', 'description' => 'School fees',
            'recorded_by' => $this->admin->id,
        ]));

        $this->actingAs($this->admin)->get(route('admin.vouchers.print', $voucher('receipt')))->assertOk()->assertSee('سند قبض');
        $this->actingAs($this->admin)->get(route('admin.vouchers.print', $voucher('payment')))->assertOk()->assertSee('سند صرف');
    }

    public function test_the_invoice_list_offers_whatsapp_only_when_the_guardian_has_a_phone(): void
    {
        $this->parent->update(['phone' => '01005556667']);

        $this->actingAs($this->admin)->get(route('admin.fees.index'))->assertOk()->assertSee('data-invoice-share', escape: false);

        $this->parent->update(['phone' => null]);

        $this->actingAs($this->admin)->get(route('admin.fees.index'))->assertOk()->assertDontSee('data-invoice-share', escape: false);
    }
}
