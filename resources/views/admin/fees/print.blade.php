@extends('layouts.print')

@section('title', 'طباعة ' . $invoice->invoice_number)

@section('content')
    <div class="z-page" style="padding:0">
        <div class="app-print-header">
            @if (tenant()?->logo_url)
                <img src="{{ tenant()->logo_url }}" alt="{{ tenant()->name }}" width="56" height="56" style="width:3.5rem;height:3.5rem;border-radius:var(--z-radius-md);object-fit:cover">
            @endif
            <div>
                <h2 style="margin:0">{{ tenant()?->name ?? 'الحضانة' }}</h2>
                <p class="app-muted" style="margin:.25rem 0 0">
                    {{ $invoice->child->branch?->name }} ·
                    @if (tenant()?->phone)<span class="z-num" class="z-ltr-text" dir="ltr">{{ tenant()->phone }}</span> · @endif
                    {{ tenant()?->address }}
                </p>
            </div>
            <div style="text-align:end">
                <h2 style="margin:0">فاتورة</h2>
                <p class="z-num app-muted" style="margin:.25rem 0 0">{{ $invoice->invoice_number }}</p>
            </div>
        </div>

        <div class="z-table-wrap" style="margin-top:1.25rem">
            <table class="z-table">
                <thead>
                    <tr>
                        <th colspan="2">{{ __('بيانات الفاتورة') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td><div class="z-cell">{{ __('الطفل') }}</div></td><td><div class="z-cell">{{ $invoice->child->name }} — {{ $invoice->child->stage->name }}</div></td></tr>
                    <tr><td><div class="z-cell">{{ __('ولي الأمر') }}</div></td><td><div class="z-cell">{{ $invoice->child->parent?->name ?? '—' }}</div></td></tr>
                    <tr><td><div class="z-cell">{{ __('تاريخ الاستحقاق') }}</div></td><td class="z-num"><div class="z-cell">{{ $invoice->due_date->format('Y-m-d') }}</div></td></tr>
                    @if ($invoice->period)<tr><td><div class="z-cell">{{ __('الفترة') }}</div></td><td class="z-num"><div class="z-cell">{{ $invoice->period_label }}</div></td></tr>@endif
                    <tr><td><div class="z-cell">{{ __('الحالة') }}</div></td><td><div class="z-cell">{{ label($invoice->status) }}</div></td></tr>
                </tbody>
            </table>
        </div>

        <div class="z-table-wrap" style="margin-top:1.25rem">
            <table class="z-table">
                <thead>
                    <tr>
                        <th>{{ __('البند') }}</th>
                        <th class="is-num">{{ __('الكمية') }}</th>
                        <th class="is-num">{{ __('المبلغ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoice->lines as $line)
                        <tr>
                            <td><div class="z-cell">{{ $line->label }}</div></td>
                            <td class="is-num z-num"><div class="z-cell">{{ $line->quantity }}</div></td>
                            <td class="is-num z-num"><div class="z-cell">{{ money($line->amount) }}</div></td>
                        </tr>
                    @empty
                        <tr><td><div class="z-cell">{{ $invoice->feePlan?->name ?? 'اشتراك' }}</div></td><td class="is-num z-num"><div class="z-cell">1</div></td><td class="is-num z-num"><div class="z-cell">{{ money($invoice->amount) }}</div></td></tr>
                    @endforelse
                    @if ((float) $invoice->discount != 0 && ! $invoice->lines->contains('kind', 'discount'))
                        <tr><td><div class="z-cell">{{ __('الخصم') }}</div></td><td class="is-num z-num"><div class="z-cell">1</div></td><td class="is-num z-num"><div class="z-cell">{{ money(-abs((float) $invoice->discount)) }}</div></td></tr>
                    @endif
                    <tr><td colspan="2"><div class="z-cell"><b>{{ __('الإجمالي المستحق') }}</b></div></td><td class="is-num z-num"><div class="z-cell"><b>{{ money($invoice->total) }}</b></div></td></tr>
                    <tr><td colspan="2"><div class="z-cell">{{ __('المحصّل حتى الآن') }}</div></td><td class="is-num z-num"><div class="z-cell">{{ money($invoice->paid_amount) }}</div></td></tr>
                    <tr><td colspan="2"><div class="z-cell">{{ __('المتبقي') }}</div></td><td class="is-num z-num"><div class="z-cell"><b>{{ money($invoice->remaining_amount) }}</b></div></td></tr>
                </tbody>
            </table>
        </div>

        @if ($invoice->payments->isNotEmpty())
            <div class="z-table-wrap" style="margin-top:1.25rem">
                <table class="z-table">
                    <thead><tr><th>{{ __('سند القبض') }}</th><th class="is-num">{{ __('المبلغ') }}</th><th>{{ __('الطريقة') }}</th><th>{{ __('التاريخ') }}</th></tr></thead>
                    <tbody>
                        @foreach ($invoice->payments as $payment)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $payment->receipt_number }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($payment->amount) }}</div></td>
                                <td><div class="z-cell">{{ label($payment->payment_method) }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $payment->payment_date->format('Y-m-d') }}</div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($invoice->notes)
            <p class="app-muted" style="margin-top:1rem">{{ $invoice->notes }}</p>
        @endif

        <div class="app-print-signatures">
            <div><span>ختم الحضانة</span></div>
            <div><span>توقيع ولي الأمر</span></div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .app-print-header { display: flex; gap: 1rem; align-items: center; justify-content: space-between; }
        .app-print-signatures { display: flex; justify-content: space-between; margin-top: 3rem; }
        .app-print-signatures > div { width: 12rem; border-top: 1px solid var(--z-border); padding-top: .5rem; text-align: center; color: var(--z-muted); }
    </style>
@endpush
