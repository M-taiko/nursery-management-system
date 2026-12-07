<?php

namespace App\Notifications;

use App\Models\FeeInvoice;

class InvoiceOverdueNotification extends ParentNotification
{
    public function __construct(public FeeInvoice $invoice) {}

    public function kind(): string
    {
        return 'invoice_overdue';
    }

    public function payload(): array
    {
        return [
            'child' => $this->invoice->child->name,
            'invoice' => $this->invoice->invoice_number,
            'remaining' => (string) $this->invoice->remaining_amount,
            'due' => $this->invoice->due_date->toDateString(),
            'route' => route('parent.invoices.show', $this->invoice),
        ];
    }
}
