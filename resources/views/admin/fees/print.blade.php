@extends('layouts.print')

@section('title', 'طباعة ' . $invoice->invoice_number)

@section('content')
    <div class="z-page" style="padding:0">
        <div class="app-print-header">
            <img src="{{ tenant()?->logo_url ?? asset('images/logo.jpg') }}" alt="{{ tenant()?->name }}" width="56" height="56" style="width:3.5rem;height:3.5rem;border-radius:var(--z-radius-md);object-fit:cover">
            <div>
                <h2 style="margin:0">{{ tenant()?->name ?? 'الحضانة' }}</h2>
                <p class="app-muted" style="margin:.25rem 0 0">
                    {{ $invoice->child->branch?->name }} ·
                    @if (tenant()?->phone)<span class="z-num" dir="ltr">{{ tenant()->phone }}</span> · @endif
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
                    <tr><td>{{ __('الطفل') }}</td><td>{{ $invoice->child->name }} — {{ $invoice->child->stage->name }}</td></tr>
                    <tr><td>{{ __('ولي الأمر') }}</td><td>{{ $invoice->child->parent->name }}</td></tr>
                    <tr><td>{{ __('تاريخ الاستحقاق') }}</td><td class="z-num">{{ $invoice->due_date->format('Y-m-d') }}</td></tr>
                    @if ($invoice->period)<tr><td>{{ __('الفترة') }}</td><td class="z-num">{{ $invoice->period }}</td></tr>@endif
                    <tr><td>{{ __('الحالة') }}</td><td>{{ label($invoice->status) }}</td></tr>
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
                            <td>{{ $line->label }}</td>
                            <td class="is-num z-num">{{ $line->quantity }}</td>
                            <td class="is-num z-num">{{ money($line->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td>{{ $invoice->feePlan?->name ?? 'اشتراك' }}</td><td class="is-num z-num">1</td><td class="is-num z-num">{{ money($invoice->amount) }}</td></tr>
                    @endforelse
                    @if ((float) $invoice->discount != 0)
                        <tr><td>{{ __('الخصم') }}</td><td class="is-num z-num">1</td><td class="is-num z-num">{{ money($invoice->discount) }}</td></tr>
                    @endif
                    <tr><td colspan="2"><b>{{ __('الإجمالي المستحق') }}</b></td><td class="is-num z-num"><b>{{ money($invoice->total) }}</b></td></tr>
                    <tr><td colspan="2">{{ __('المحصّل حتى الآن') }}</td><td class="is-num z-num">{{ money($invoice->paid_amount) }}</td></tr>
                    <tr><td colspan="2">{{ __('المتبقي') }}</td><td class="is-num z-num"><b>{{ money($invoice->remaining_amount) }}</b></td></tr>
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
                                <td class="z-num">{{ $payment->receipt_number }}</td>
                                <td class="is-num z-num">{{ money($payment->amount) }}</td>
                                <td>{{ label($payment->payment_method) }}</td>
                                <td class="z-num">{{ $payment->payment_date->format('Y-m-d') }}</td>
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
