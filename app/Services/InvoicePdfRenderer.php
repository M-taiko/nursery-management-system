<?php

namespace App\Services;

use App\Models\FeeInvoice;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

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
        // One document per request: the wrapper is built fresh, never shared between two renders.
        $this->pdf = app('dompdf.wrapper');

        // dompdf copies the fonts it embeds, parses them through a temp file and writes their metrics
        // into these directories. Hosts that lock PHP to the account directory (open_basedir) have no
        // writable system temp directory, so nothing may point at one.
        $options = $this->pdf->getDomPDF()->getOptions();
        $options->set('fontDir', self::writableFontDirectory($options->get('fontDir')));
        $options->set('fontCache', $options->get('fontDir'));
        $options->set('tempDir', self::writableFontDirectory(storage_path('framework/cache')));
    }

    public function render(FeeInvoice $invoice): string
    {
        $invoice->loadMissing(['child.parent', 'child.stage', 'child.branch', 'feePlan', 'lines', 'payments.receiver']);

        $metrics = $this->pdf->getDomPDF()->getFontMetrics();

        foreach (self::FONTS as $font) {
            // A font that fails to register is not a warning: dompdf would fall back to a Latin-only
            // font and every Arabic word would leave the page blank.
            throw_unless($metrics->registerFont(
                ['family' => 'Rubik', 'style' => 'normal', 'weight' => $font['weight']],
                resource_path('fonts/rubik/'.$font['file']),
            ), RuntimeException::class, 'The invoice font '.$font['file'].' could not be registered.');
        }

        $this->pdf->loadHTML(view('admin.fees.pdf', ['invoice' => $invoice, 'nursery' => tenant()])->render());
        $this->pdf->setPaper('a4');

        return $this->pdf->output();
    }

    /** The configured font directory when it can be written to, else one under the system temp directory. */
    private static function writableFontDirectory(string $preferred): string
    {
        try {
            File::ensureDirectoryExists($preferred);
        } catch (Throwable) {
            // Not usable; the temp directory below takes over.
        }

        if (is_dir($preferred) && is_writable($preferred)) {
            return $preferred;
        }

        $fallback = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nursery-pdf-fonts';
        File::ensureDirectoryExists($fallback);

        return $fallback;
    }
}
