<?php

namespace App\Services;

use App\Models\FeeInvoice;
use Illuminate\Support\Facades\File;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * An invoice as a PDF the nursery sends on WhatsApp: Rubik (the shell's typeface) embedded, A4.
 * mPDF joins Arabic letters and writes them right to left by itself.
 */
class InvoicePdfRenderer
{
    public function render(FeeInvoice $invoice): string
    {
        $invoice->loadMissing(['child.parent', 'child.stage', 'child.branch', 'feePlan', 'lines', 'payments.receiver']);

        $pdf = $this->document();
        $pdf->SetDirectionality('rtl');
        $pdf->SetTitle($invoice->invoice_number);
        $html = view('admin.fees.pdf', ['invoice' => $invoice, 'nursery' => tenant()])->render();

        // Short-vowel marks (shadda, tanween…) have no place in mPDF's layout of this font and would print as boxes.
        $pdf->WriteHTML(preg_replace('/[\x{064B}-\x{0652}]/u', '', $html));

        return $pdf->Output('', Destination::STRING_RETURN);
    }

    private function document(): Mpdf
    {
        // Hosts that lock PHP to the account directory (open_basedir) have no writable system
        // temp directory: the font cache lives in the app's own storage.
        $tempDir = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($tempDir);

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 14,
            'margin_bottom' => 18,
            'tempDir' => $tempDir,
            'fontDir' => [...(new ConfigVariables)->getDefaults()['fontDir'], resource_path('fonts/rubik')],
            'fontdata' => (new FontVariables)->getDefaults()['fontdata'] + [
                'rubik' => [
                    'R' => 'Rubik-400.ttf',
                    'B' => 'Rubik-700.ttf',
                    // Without OpenType layout the letters stand apart and accents drift.
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => 'rubik',
        ]);
    }
}
