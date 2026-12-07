<?php

namespace App\Notifications;

use App\Models\FeeInvoice;

class InvoiceIssuedNotification extends ParentNotification
{
    public function __construct(public FeeInvoice $invoice) {}

    public function kind(): string
    {
        return 'invoice_issued';
    }

    public function payload(): array
    {
        return [
            'child' => $this->invoice->child->name,
            'invoice' => $this->invoice->invoice_number,
            'total' => (string) $this->invoice->total,
            'due' => $this->invoice->due_date->toDateString(),
            'route' => route('parent.invoices.show', $this->invoice),
        ];
    }
}
