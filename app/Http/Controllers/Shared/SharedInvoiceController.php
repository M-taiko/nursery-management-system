<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Services\InvoicePdfRenderer;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The invoice a parent opens from a WhatsApp message: the expiring signature on the link is the only credential. */
class SharedInvoiceController extends Controller
{
    public function __construct(private InvoicePdfRenderer $renderer, private TenantContext $context) {}

    public function __invoke(Request $request, FeeInvoice $invoice): StreamedResponse
    {
        // A cancelled invoice, or one of a nursery that no longer exists, is never handed out.
        abort_if($invoice->status === 'cancelled' || $invoice->tenant === null, 404);

        $filename = $invoice->invoice_number.'.pdf';

        return $this->context->runFor($invoice->tenant, null, fn () => response()->streamDownload(
            fn () => print $this->renderer->render($invoice),
            $filename,
            ['Content-Type' => 'application/pdf'],
            'inline',
        ));
    }
}
