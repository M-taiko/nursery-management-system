<?php

namespace App\Services;

use App\Models\FeeInvoice;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Facades\File;

/** An invoice as a PDF the nursery sends on WhatsApp: Rubik (the shell's typeface) embedded, A4, one or two pages. */
class InvoicePdfRenderer
{
    /** Registered on dompdf's metrics before every render: it keeps no font state between requests. */
    private const FONTS = [
        ['weight' => 'normal', 'file' => 'Rubik-400.ttf'],
        ['weight' => 'bold', 'file' => 'Rubik-700.ttf'],
    ];

    private PDF $pdf;

    public function __construct()
    {
        // dompdf writes the parsed font metrics beside the fonts it ships with; a fresh host has none yet.
        File::ensureDirectoryExists(storage_path('fonts'));

        // One document per request: the wrapper is built fresh, never shared between two renders.
        $this->pdf = app('dompdf.wrapper');
    }

    public function render(FeeInvoice $invoice): string
    {
        $invoice->loadMissing(['child.parent', 'child.stage', 'child.branch', 'feePlan', 'lines', 'payments.receiver']);

        $metrics = $this->pdf->getDomPDF()->getFontMetrics();

        foreach (self::FONTS as $font) {
            $metrics->registerFont(
                ['family' => 'Rubik', 'style' => 'normal', 'weight' => $font['weight']],
                resource_path('fonts/rubik/'.$font['file']),
            );
        }

        $this->pdf->loadHTML(view('admin.fees.pdf', ['invoice' => $invoice, 'nursery' => tenant()])->render());
        $this->pdf->setPaper('a4');

        return $this->pdf->output();
    }
}
