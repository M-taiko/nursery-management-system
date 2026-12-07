<?php

namespace App\Notifications;

use App\Models\Payment;

class PaymentReceivedNotification extends ParentNotification
{
    public function __construct(public Payment $payment) {}

    public function kind(): string
    {
        return 'payment_received';
    }

    public function payload(): array
    {
        return [
            'child' => $this->payment->feeInvoice->child->name,
            'invoice' => $this->payment->feeInvoice->invoice_number,
            'amount' => (string) $this->payment->amount,
            'receipt' => $this->payment->receipt_number,
            'route' => route('parent.invoices.show', $this->payment->feeInvoice),
        ];
    }
}
