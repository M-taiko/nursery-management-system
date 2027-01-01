<?php

namespace App\Services;

use App\Support\DocumentNumbers;
use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\ChildSubscriptionItem;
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
use Illuminate\Validation\ValidationException;

class FeeService
{
    public function __construct(private TenantContext $context) {}

    public function getInvoices(array $filters = [])
    {
        return FeeInvoice::with(['child.parent', 'feePlan', 'payments'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->withStatus($status))
            ->when($filters['child_id'] ?? null, fn ($q, $id) => $q->where('child_id', $id))
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->whereHas('child', fn ($c) => $c
                ->where('name', 'like', "%{$term}%")
                ->orWhere('name_ar', 'like', "%{$term}%")))
            ->when(($filters['from_date'] ?? null) || ($filters['to_date'] ?? null), function ($q) use ($filters) {
                $q->whereBetween('due_date', [$filters['from_date'] ?? '1970-01-01', $filters['to_date'] ?? '2999-12-31']);
            })
            ->latest('due_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function createInvoice(array $data, array $lines = []): FeeInvoice
    {
        $amount = (float) $data['amount'];
        $discount = (float) ($data['discount'] ?? 0);

        return DocumentNumbers::inTurn(function () use ($data, $lines, $amount, $discount) {
            $invoice = FeeInvoice::create([
                ...collect($data)->except(['lines'])->all(),
                'invoice_number' => FeeInvoice::generateInvoiceNumber(),
                'discount' => $discount,
                'total' => $amount - $discount,
                'status' => $amount - $discount > 0 ? 'pending' : 'paid',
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
     * A plan paid for several months at once is charged when its cover runs
     * out, and a one-time add-on only once; months in between carry the rest.
     * An active child with no subscription to bill is skipped and named in the result.
     */
    public function generateMonthlyInvoices(string $period): MonthlyInvoiceRun
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        $periodStart = Carbon::create($year, $month, 1)->startOfDay();
        $dueDate = $periodStart->copy()->endOfMonth();
        $tenant = $this->context->tenant();

        $created = 0;
        $skipped = 0;

        ChildSubscription::active()
            ->whereHas('child', fn ($q) => $q->where('status', 'active'))
            ->whereDate('start_date', '<=', $dueDate)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $periodStart))
            ->with(['child.parent', 'feePlan', 'items.feeItem'])
            ->get()
            ->each(function (ChildSubscription $subscription) use ($period, $periodStart, $dueDate, $tenant, &$created, &$skipped) {
                if (! $subscription->is_active) {
                    $skipped++;

                    return;
                }

                if (FeeInvoice::where('child_id', $subscription->child_id)->where('period', $period)->exists()) {
                    $skipped++;

                    return;
                }

                $chargesPlan = ! $this->planAlreadyCovers($subscription, $periodStart);
                $items = $subscription->items->reject(fn ($item) => $this->oneTimeItemAlreadyBilled($subscription, $item));

                if (! $chargesPlan && $items->isEmpty()) {
                    $skipped++;

                    return;
                }

                DocumentNumbers::inTurn(function () use ($subscription, $items, $chargesPlan, $period, $dueDate, $tenant, &$created) {
                    $child = $subscription->child;

                    $lines = collect($chargesPlan ? [
                        [
                            'label' => $subscription->feePlan->name,
                            'kind' => 'plan',
                            'amount' => (float) $subscription->feePlan->amount,
                        ],
                    ] : []);

                    $lines = $lines->concat($items->map(fn ($item) => [
                        'label' => $item->feeItem->name,
                        'kind' => 'addon',
                        'amount' => (float) $item->amount,
                    ]));

                    $discounts = (float) $subscription->discount_percent;
                    $siblingPercent = $this->siblingPercentFor($child, $tenant);

                    if ($siblingPercent > 0 && $this->isYoungerSibling($child)) {
                        $discounts += $siblingPercent;
                    }

                    // Two generous discounts together can never make the nursery owe the family.
                    $discounts = min(100.0, $discounts);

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
                        // Add-ons alone charge no plan: naming it would read as another payment of it.
                        'fee_plan_id' => $chargesPlan ? $subscription->fee_plan_id : null,
                        'period' => $period,
                        'amount' => $lines->where('kind', '!=', 'discount')->sum('amount'),
                        'discount' => $lines->where('kind', 'discount')->sum('amount'),
                        'total' => $total,
                        'due_date' => $dueDate->toDateString(),
                        'status' => $total > 0 ? 'pending' : 'paid',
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

    public function recordPayment(array $data, int $receiverId, ?string $paidBy = null): Payment
    {
        return DocumentNumbers::inTurn(function () use ($data, $receiverId, $paidBy) {
            $invoice = FeeInvoice::lockForUpdate()->findOrFail($data['fee_invoice_id']);

            if ($invoice->status === 'cancelled') {
                throw ValidationException::withMessages(['amount' => __('fees.invoice_cancelled')]);
            }

            if (round((float) $data['amount'] - $invoice->remaining_amount, 2) > 0) {
                throw ValidationException::withMessages(['amount' => __('fees.exceeds_remaining', ['amount' => money($invoice->remaining_amount)])]);
            }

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
                'party_name' => $paidBy ?? $invoice->child->parent?->name ?? $invoice->child->name,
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

    /**
     * Removes a voucher. The receipt of an invoice payment takes the payment with it, or the
     * invoice would stay settled by money no document shows. Returns whether a payment was reversed.
     */
    public function deleteVoucher(Voucher $voucher): bool
    {
        return DB::transaction(function () use ($voucher) {
            $payment = $voucher->type === 'receipt' && $voucher->fee_invoice_id !== null
                ? Payment::where('receipt_number', $voucher->reference)->where('fee_invoice_id', $voucher->fee_invoice_id)->first()
                : null;

            $payment?->delete();
            $voucher->delete();
            $payment?->feeInvoice?->recalculateStatus();

            return $payment !== null;
        });
    }

    public function sendOverdueReminders(): int
    {
        $invoices = FeeInvoice::overdue()->with(['child.parent', 'payments'])->get();

        $invoices->each(fn (FeeInvoice $invoice) => $invoice->child->parent?->notify(new InvoiceOverdueNotification($invoice)));

        return $invoices->count();
    }

    public function getOverdueInvoices()
    {
        return FeeInvoice::overdue()->with(['child.parent', 'feePlan', 'payments'])->latest('due_date')->get();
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

    /** Whether an earlier invoice of the plan (a quarter, half a year or a year paid at once) still covers this month. */
    private function planAlreadyCovers(ChildSubscription $subscription, Carbon $periodStart): bool
    {
        $months = $subscription->feePlan->billing_months;

        return $months > 1 && FeeInvoice::where('child_id', $subscription->child_id)
            ->where('fee_plan_id', $subscription->fee_plan_id)
            ->where('status', '!=', 'cancelled')
            ->where('period', '>', $periodStart->copy()->subMonths($months)->format('Y-m'))
            ->where('period', '<', $periodStart->format('Y-m'))
            ->exists();
    }

    /** A registration fee and the like is charged once per child, not every month it stays on the subscription. */
    private function oneTimeItemAlreadyBilled(ChildSubscription $subscription, ChildSubscriptionItem $item): bool
    {
        return $item->feeItem->frequency === 'one_time' && FeeInvoiceLine::where('kind', 'addon')
            ->where('label', $item->feeItem->name)
            ->whereIn('fee_invoice_id', FeeInvoice::where('child_id', $subscription->child_id)
                ->where('status', '!=', 'cancelled')->select('id'))
            ->exists();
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
