@props(['invoice', 'labeled' => false, 'linkOnly' => false])

@php
    $parent = $invoice->child?->parent;
    $phone = $parent?->phone;
    $link = URL::temporarySignedRoute('shared.invoices.show', now()->addDays(7), ['invoice' => $invoice->id]);
    $message = 'مرحباً ' . ($parent?->name ?? '') . '،' . "\n"
        . 'فاتورة ' . $invoice->invoice_number . ' لطفلك ' . $invoice->child->name . ' — الإجمالي ' . money($invoice->total)
        . ' وتستحق في ' . $invoice->due_date->format('Y-m-d') . '.' . "\n"
        . ($linkOnly ? 'افتح الفاتورة مباشرة من الرابط:' : 'الفاتورة مرفقة، أو افتحها مباشرة من الرابط:') . "\n" . $link;
    $whatsapp = App\Support\PhoneNumber::whatsappLink($phone, $message);
@endphp

@if (! $whatsapp)
    <button type="button" class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" disabled data-zad-tooltip="لا يوجد هاتف لولي الأمر" aria-label="لا يوجد هاتف لولي الأمر"><i class="pi pi-send"></i></button>
@elseif ($linkOnly)
    {{-- For browsers that cannot hand a file to WhatsApp: the chat opens with the invoice's link in the message. --}}
    <a class="z-btn z-btn-text" href="{{ $whatsapp }}" target="_blank" rel="noopener"><i class="pi pi-link"></i><span>إرسال كرابط</span></a>
@else
    <button type="button" class="z-btn z-btn-sm {{ $labeled ? '' : 'z-btn-text z-btn-rounded z-btn-icon-only' }}" data-invoice-share
            data-pdf-url="{{ route('admin.fees.pdf', $invoice) }}"
            data-file-name="{{ $invoice->invoice_number }}.pdf"
            data-whatsapp-url="{{ $whatsapp }}"
            data-message="{{ $message }}"
            data-busy-text="جارٍ تجهيز الفاتورة…"
            data-error-text="تعذر تجهيز الفاتورة للمشاركة"
            data-zad-tooltip="إرسال عبر واتساب" aria-label="إرسال الفاتورة عبر واتساب">
        <i class="pi pi-send"></i>@if ($labeled)<span>إرسال عبر واتساب</span>@endif
    </button>
@endif
