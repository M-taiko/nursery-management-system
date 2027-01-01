<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Money the nursery took: invoice payments, plus receipt vouchers recorded by hand with no payment behind them. */
class Collections
{
    /** Vouchers typed in on the vouchers page; the ones recordPayment() writes beside a payment are already counted there. */
    public static function manualReceipts(): Builder
    {
        return Voucher::where('type', 'receipt')
            ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('payments')
                ->whereColumn('payments.receipt_number', 'vouchers.reference'));
    }

    /** A payment carries no branch of its own: it belongs to its invoice's, which the chosen branch filters. */
    private static function payments(): Builder
    {
        return Payment::whereHas('feeInvoice');
    }

    /** @return Collection<int, array{date: string, amount: string}> every amount received, with its date */
    public static function received(): Collection
    {
        $payments = self::payments()->get(['payment_date', 'amount'])
            ->map(fn (Payment $payment) => ['date' => $payment->payment_date->toDateString(), 'amount' => $payment->amount]);

        $vouchers = self::manualReceipts()->get(['voucher_date', 'amount'])
            ->map(fn (Voucher $voucher) => ['date' => $voucher->voucher_date->toDateString(), 'amount' => $voucher->amount]);

        return $payments->concat($vouchers)->values();
    }

    public static function receivedBetween(string $from, string $to): float
    {
        return (float) self::payments()->whereBetween('payment_date', [$from, $to])->sum('amount')
            + (float) self::manualReceipts()->whereBetween('voucher_date', [$from, $to])->sum('amount');
    }
}
