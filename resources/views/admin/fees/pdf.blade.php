@php
    $invoice->loadMissing(['child.parent', 'child.stage', 'child.branch', 'feePlan', 'lines', 'payments.receiver']);
    $currency = $nursery?->currency ?? 'EGP';
    $branch = $invoice->child->branch;
    // Only an uploaded logo in a format dompdf draws; without one the nursery's name stands alone.
    $logo = $nursery?->logo_path ? App\Support\LocalFile::imageDataUrl(Storage::disk('public')->path($nursery->logo_path)) : '';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 14mm 14mm 18mm; }
        body { font-family: Rubik, sans-serif; font-size: 10.5pt; color: #0f172a; direction: rtl; text-align: right; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 8px; vertical-align: top; }
        .muted { color: #526075; font-size: 9pt; }
        .num { text-align: left; direction: ltr; unicode-bidi: embed; white-space: nowrap; }
        .head { border-bottom: 2px solid #0f172a; padding-bottom: 8px; }
        .head td { vertical-align: middle; }
        .logo { width: 52px; height: 52px; border-radius: 8px; object-fit: cover; }
        .nursery { font-size: 15pt; font-weight: bold; }
        .title { font-size: 20pt; font-weight: bold; color: #0369a1; text-align: left; }
        .title-num { font-size: 11pt; text-align: left; }
        .facts { margin-top: 14px; border: 1px solid #d8dfea; border-radius: 6px; }
        .facts th { width: 22%; color: #526075; font-weight: normal; font-size: 9pt; background: #f6f8fb; text-align: right; }
        .facts td { width: 28%; }
        h3 { font-size: 11pt; margin: 16px 0 6px; }
        .lines thead th { background: #0f172a; color: #ffffff; font-size: 9.5pt; font-weight: normal; }
        .lines tbody td { border-bottom: 1px solid #d8dfea; }
        .lines tbody tr.total td { border-top: 2px solid #0f172a; border-bottom: none; font-weight: bold; font-size: 12pt; padding-top: 8px; }
        .lines .discount { color: #15803d; }
        .totals { margin-top: 14px; width: 60%; margin-left: auto; }
        .totals th { color: #526075; font-weight: normal; text-align: right; border-bottom: 1px solid #d8dfea; }
        .totals td { text-align: left; border-bottom: 1px solid #d8dfea; }
        .totals tr.due th, .totals tr.due td { font-weight: bold; font-size: 12.5pt; border-top: 2px solid #0f172a; border-bottom: none; }
        .totals tr.due.is-outstanding th, .totals tr.due.is-outstanding td { color: #b91c1c; }
        .words { margin-top: 14px; padding: 8px 10px; border: 1px dashed #d8dfea; border-radius: 6px; background: #f6f8fb; }
        .payments thead th { background: #f6f8fb; color: #526075; font-weight: normal; font-size: 9pt; text-align: right; }
        .payments thead th:first-child { text-align: left; }
        .payments tbody td { border-bottom: 1px solid #d8dfea; }
        .signs { margin-top: 36px; }
        .signs td { width: 33%; text-align: center; color: #526075; font-size: 9pt; }
        .signs .line { border-top: 1px solid #94a3b8; padding-top: 4px; margin: 0 18px; }
        .foot { margin-top: 22px; padding-top: 6px; border-top: 1px solid #d8dfea; text-align: center; }
    </style>
</head>
<body>
    {{-- Columns are written in their visual left-to-right order: dompdf does not mirror a table for RTL. --}}
    <table class="head">
        <tr>
            <td style="text-align:left">
                <div class="title">فاتورة</div>
                <div class="title-num">{{ $invoice->invoice_number }}</div>
                <div class="muted">تاريخ الإصدار: {{ $invoice->created_at->format('Y-m-d') }}</div>
            </td>
            <td style="text-align:right">
                <div class="nursery">{{ $nursery?->name ?? 'الحضانة' }}</div>
                @if ($branch?->name)<div class="muted">{{ $branch->name }}</div>@endif
                @if ($nursery?->phone || $nursery?->address)
                    <div class="muted">{{ $nursery?->address }}@if ($nursery?->phone) · <span dir="ltr">{{ $nursery->phone }}</span>@endif</div>
                @endif
            </td>
            <td width="64" style="text-align:left">
                @if ($logo !== '')
                    <img class="logo" src="{{ $logo }}">
                @endif
            </td>
        </tr>
    </table>

    <table class="facts">
        <tr>
            <td>{{ $invoice->child->name }}@if ($invoice->child->stage) · {{ $invoice->child->stage->name }}@endif</td>
            <th>الطفل</th>
            <td>{{ $invoice->child->parent?->name ?? '—' }}@if ($invoice->child->parent?->phone) · <span dir="ltr">{{ $invoice->child->parent->phone }}</span>@endif</td>
            <th>ولي الأمر</th>
        </tr>
        <tr>
            <td class="num">{{ $invoice->period_label ?? '—' }}</td>
            <th>الفترة</th>
            <td>{{ $invoice->feePlan?->name ?? '—' }}</td>
            <th>الباقة</th>
        </tr>
        <tr>
            <td>{{ label($invoice->isOverdue() ? 'overdue' : $invoice->status) }}</td>
            <th>الحالة</th>
            <td class="num">{{ $invoice->due_date->format('Y-m-d') }}</td>
            <th>تاريخ الاستحقاق</th>
        </tr>
    </table>

    <h3>بنود الفاتورة</h3>
    <table class="lines">
        <thead>
            <tr>
                <th width="22%">المبلغ</th>
                <th width="10%">الكمية</th>
                <th>البند</th>
                <th width="6%">#</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoice->lines as $index => $line)
                <tr>
                    <td class="num @if ($line->kind === 'discount') discount @endif">{{ money($line->amount, $currency) }}</td>
                    <td class="num">{{ $line->quantity }}</td>
                    <td>{{ $line->label }} @if ($line->kind === 'addon' || $line->kind === 'adjustment')<span class="muted">({{ label($line->kind) }})</span>@endif</td>
                    <td class="num">{{ $index + 1 }}</td>
                </tr>
            @empty
                <tr>
                    <td class="num">{{ money($invoice->amount, $currency) }}</td>
                    <td class="num">1</td>
                    <td>{{ $invoice->feePlan?->name ?? 'اشتراك' }}</td>
                    <td class="num">1</td>
                </tr>
            @endforelse
            <tr class="total">
                <td class="num">{{ money($invoice->total, $currency) }}</td>
                <td colspan="3">الإجمالي المستحق</td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        @if ((float) $invoice->discount != 0)
            <tr><th>الخصم</th><td class="num discount">{{ money(-abs((float) $invoice->discount), $currency) }}</td></tr>
        @endif
        <tr><th>المحصّل حتى الآن</th><td class="num">{{ money($invoice->paid_amount, $currency) }}</td></tr>
        <tr class="due @if ($invoice->remaining_amount > 0) is-outstanding @endif"><th>المتبقي</th><td class="num">{{ money($invoice->remaining_amount, $currency) }}</td></tr>
    </table>

    <div class="words">{{ App\Support\AmountInWords::money(number_format((float) $invoice->total, 2, '.', ''), $currency) }}</div>

    @if ($invoice->payments->isNotEmpty())
        <h3>سندات القبض</h3>
        <table class="payments">
            <thead>
                <tr>
                    <th>المبلغ</th>
                    <th>طريقة الدفع</th>
                    <th>التاريخ</th>
                    <th>رقم السند</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->payments as $payment)
                    <tr>
                        <td class="num">{{ money($payment->amount, $currency) }}</td>
                        <td>{{ label($payment->payment_method) }}</td>
                        <td class="num">{{ $payment->payment_date->format('Y-m-d') }}</td>
                        <td class="num">{{ $payment->receipt_number }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($invoice->notes)
        <p style="margin-top:12px" class="muted">{{ $invoice->notes }}</p>
    @endif

    <table class="signs">
        <tr>
            <td><div class="line">توقيع ولي الأمر</div></td>
            <td><div class="line">المحاسب</div></td>
            <td><div class="line">ختم الحضانة</div></td>
        </tr>
    </table>

    <div class="foot muted">صدرت إلكترونياً من {{ $nursery?->name ?? 'نظام الروضة' }} · {{ $invoice->invoice_number }}</div>
</body>
</html>
