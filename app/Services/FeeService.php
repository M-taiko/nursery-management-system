<?php

namespace App\Services;

use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\FeeInvoice;
use App\Models\FeeInvoiceLine;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\Voucher;
use App\Notifications\InvoiceIssuedNotification;
use App\Notifications\InvoiceOverdueNotification;
use App\Notifications\PaymentReceivedNotification;
use App\Tenancy\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FeeService
{
    public function __construct(private TenantContext $context) {}

    public function getInvoices(array $filters = [])
    {
        return FeeInvoice::with(['child.parent', 'feePlan', 'payments'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['child_id'] ?? null, fn ($q, $id) => $q->where('child_id', $id))
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->whereHas('child', fn ($c) => $c
                ->where('name', 'like', "%{$term}%")
                ->orWhere('name_ar', 'like', "%{$term}%")))
            ->when(($filters['from_date'] ?? null) || ($filters['to_date'] ?? null), function ($q) use ($filters) {
                $q->whereBetween('due_date', [$filters['from_date'] ?? '1970-01-01', $filters['to_date'] ?? '2999-12-31']);
            })
            ->latest('due_date')
            ->paginate(15)
            ->withQueryString();
    }

    public function createInvoice(array $data, array $lines = []): FeeInvoice
    {
        $amount = (float) $data['amount'];
        $discount = (float) ($data['discount'] ?? 0);

        return DB::transaction(function () use ($data, $lines, $amount, $discount) {
            $invoice = FeeInvoice::create([
                ...collect($data)->except(['lines'])->all(),
                'invoice_number' => FeeInvoice::generateInvoiceNumber(),
                'total' => $amount - $discount,
            ]);

            if ($lines !== []) {
                $this->syncLines($invoice, $lines);
            } else {
                $invoice->lines()->create([
                    'label' => $invoice->feePlan?->name ?? __('fees.subscription_fee'),
                    'kind' => 'plan',
                    'amount' => $amount,
                ]);

                if ($discount > 0) {
                    $invoice->lines()->create([
                        'label' => __('fees.discount'),
                        'kind' => 'discount',
                        'amount' => -$discount,
                    ]);
                }
            }

            $invoice->child->parent?->notify(new InvoiceIssuedNotification($invoice));

            return $invoice->load('lines');
        });
    }

    /**
     * Monthly run: one invoice per active subscription, composed of the plan
     * fee, the child's selected add-ons and the tenant's sibling discount.
     * An active child with no subscription to bill is skipped and named in the result.
     */
    public function generateMonthlyInvoices(string $period): MonthlyInvoiceRun
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        $dueDate = Carbon::create($year, $month, 1)->endOfMonth();
        $tenant = $this->context->tenant();

        $created = 0;
        $skipped = 0;

        ChildSubscription::active()
            ->with(['child.parent', 'feePlan', 'items.feeItem'])
            ->get()
            ->each(function (ChildSubscription $subscription) use ($period, $dueDate, $tenant, &$created, &$skipped) {
                if (! $subscription->is_active) {
                    $skipped++;

                    return;
                }

                if (FeeInvoice::where('child_id', $subscription->child_id)->where('period', $period)->exists()) {
                    $skipped++;

                    return;
                }

                DB::transaction(function () use ($subscription, $period, $dueDate, $tenant, &$created) {
                    $child = $subscription->child;

                    $lines = collect([
                        [
                            'label' => $subscription->feePlan->name,
                            'kind' => 'plan',
                            'amount' => (float) $subscription->feePlan->amount,
                        ],
                    ]);

                    $lines = $lines->merge($subscription->items->map(fn ($item) => [
                        'label' => $item->feeItem->name,
                        'kind' => 'addon',
                        'amount' => (float) $item->amount,
                    ]));

                    $discounts = (float) $subscription->discount_percent;
                    $siblingPercent = $this->siblingPercentFor($child, $tenant);

                    if ($siblingPercent > 0 && $this->isYoungerSibling($child)) {
                        $discounts += $siblingPercent;
                    }

                    if ($discounts > 0) {
                        $subtotal = $lines->sum('amount');
                        $lines->push([
                            'label' => __('fees.sibling_discount', ['percent' => $discounts]),
                            'kind' => 'discount',
                            'amount' => -round($subtotal * $discounts / 100, 2),
                        ]);
                    }

                    $total = round($lines->sum('amount'), 2);

                    $invoice = FeeInvoice::create([
                        'invoice_number' => FeeInvoice::generateInvoiceNumber(),
                        'child_id' => $child->id,
                        'fee_plan_id' => $subscription->fee_plan_id,
                        'period' => $period,
                        'amount' => $lines->where('kind', '!=', 'discount')->sum('amount'),
                        'discount' => $lines->where('kind', 'discount')->sum('amount'),
                        'total' => $total,
                        'due_date' => $dueDate->toDateString(),
                        'status' => 'pending',
                    ]);

                    $invoice->lines()->createMany($lines);
                    $child->parent?->notify(new InvoiceIssuedNotification($invoice));

                    $created++;
                });
            });

        $unbilled = Child::query()->active()
            ->whereDoesntHave('subscriptions', fn ($q) => $q->where('status', 'active')
                ->whereDate('start_date', '<=', today())
                ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today())))
            ->with('branch')
            ->orderBy('name')
            ->get();

        return new MonthlyInvoiceRun($created, $skipped, $unbilled);
    }

    public function recordPayment(array $data, int $receiverId): Payment
    {
        return DB::transaction(function () use ($data, $receiverId) {
            $invoice = FeeInvoice::lockForUpdate()->findOrFail($data['fee_invoice_id']);

            $payment = Payment::create([
                ...$data,
                'receipt_number' => Payment::generateReceiptNumber(),
                'received_by' => $receiverId,
            ]);

            Voucher::create([
                'number' => Voucher::generateNumber(),
                'type' => 'receipt',
                'amount' => $payment->amount,
                'voucher_date' => $payment->payment_date,
                'party_name' => $invoice->child->parent?->name ?? $invoice->child->name,
                'payment_method' => $payment->payment_method,
                'reference' => $payment->receipt_number,
                'description' => __('fees.voucher_for_invoice', ['invoice' => $invoice->invoice_number]),
                'fee_invoice_id' => $invoice->id,
                'recorded_by' => $receiverId,
            ]);

            $invoice->recalculateStatus();
            $invoice->child->parent?->notify(new PaymentReceivedNotification($payment));

            return $payment;
        });
    }

    public function sendOverdueReminders(): int
    {
        $invoices = FeeInvoice::overdue()->with('child.parent')->get();

        $invoices->each(fn (FeeInvoice $invoice) => $invoice->child->parent?->notify(new InvoiceOverdueNotification($invoice)));

        return $invoices->count();
    }

    public function getOverdueInvoices()
    {
        return FeeInvoice::overdue()->with(['child.parent', 'feePlan'])->latest('due_date')->get();
    }

    public function getChildFeeHistory(int $childId)
    {
        return FeeInvoice::where('child_id', $childId)
            ->with(['feePlan', 'payments.receiver', 'lines'])
            ->latest('due_date')
            ->get();
    }

    /**
     * Removing an invoice takes its collections and receipt vouchers with it:
     * a payment left pointing at a deleted invoice breaks every list that
     * links the payment back to its invoice.
     */
    public function deleteInvoice(FeeInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice->payments()->delete();
            Voucher::where('fee_invoice_id', $invoice->id)->delete();

            $invoice->delete();
        });
    }

    private function syncLines(FeeInvoice $invoice, array $lines): void
    {
        $invoice->lines()->delete();

        $invoice->lines()->createMany(collect($lines)->map(fn ($line) => [
            'label' => $line['label'],
            'kind' => $line['kind'] ?? 'adjustment',
            'amount' => (float) $line['amount'],
            'quantity' => (int) ($line['quantity'] ?? 1),
        ]));
    }

    private function siblingPercentFor(Child $child, ?Tenant $tenant): float
    {
        return (float) ($tenant->sibling_discount_percent ?? 0);
    }

    /** The sibling discount applies to the younger child of the same parent. */
    private function isYoungerSibling(Child $child): bool
    {
        return $child->parent()
            ->whereHas('children', fn ($q) => $q->whereDate('birth_date', '<', $child->birth_date->toDateString()))
            ->exists();
    }
}
