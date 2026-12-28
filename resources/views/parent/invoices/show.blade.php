@extends('layouts.app')

@section('title', 'فاتورة ' . $invoice->invoice_number)

@section('content')
    <x-z.page-head title="فاتورة {{ $invoice->invoice_number }}" desc="{{ $invoice->child->name }} · استحقاق {{ $invoice->due_date->format('Y-m-d') }}">
        <x-slot:actions>
            <a class="z-btn z-btn-outlined" href="{{ route('parent.invoices.print', $invoice) }}"><i class="pi pi-print"></i><span>طباعة</span></a>
            <a class="z-btn z-btn-outlined" href="{{ route('parent.invoices.index') }}"><i class="pi pi-arrow-left"></i><span>كل الفواتير</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="بنود الفاتورة" hint="الباقة + الخدمات الإضافية − الخصومات">
                <div class="z-table-wrap">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('البند') }}</th>
                                <th class="is-wrap">{{ __('التفاصيل') }}</th>
                                <th class="is-num">{{ __('المبلغ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoice->lines as $line)
                                <tr>
                                    <td><div class="z-cell">{{ $line->label }}</div></td>
                                    <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $line->kind ? label($line->kind) : '—' }}</small></div></td>
                                    <td class="is-num z-num"><div class="z-cell">{{ money($line->amount) }}</div></td>
                                </tr>
                            @empty
                                <tr><td><div class="z-cell">{{ $invoice->feePlan?->name ?? 'اشتراك' }}</div></td><td class="is-wrap"><div class="z-cell">—</div></td><td class="is-num z-num"><div class="z-cell">{{ money($invoice->total) }}</div></td></tr>
                            @endforelse
                            <tr>
                                <td colspan="2" style="text-align:start"><div class="z-cell"><b>{{ __('الإجمالي') }}</b></div></td>
                                <td class="is-num z-num"><div class="z-cell"><b>{{ money($invoice->total) }}</b></div></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-z.card>

            <x-z.card title="سجل المدفوعات">
                @forelse ($invoice->payments as $payment)
                    <div class="app-kv">
                        <span>
                            {{ $payment->payment_date->format('Y-m-d') }} · {{ label($payment->payment_method) }}
                            @if ($payment->receipt_number)
                                <small class="app-muted z-num">سند {{ $payment->receipt_number }}</small>
                            @endif
                        </span>
                        <span class="z-num" style="color:var(--z-good-text);font-weight:700">{{ money($payment->amount) }}</span>
                    </div>
                @empty
                    <x-z.empty icon="pi-money-bill" title="لم تُسجل دفعات" />
                @endforelse

                @if ($invoice->payments->isNotEmpty())
                    <div class="app-kv"><span>{{ __('المحصّل') }}</span><span class="z-num">{{ money($invoice->paid_amount) }}</span></div>
                    <div class="app-kv"><span>{{ __('المتبقي') }}</span><span class="z-num" style="color:var(--z-bad-text)">{{ money($invoice->remaining_amount) }}</span></div>
                    <div class="app-kv"><span>{{ __('الحالة') }}</span><x-z.status :value="$invoice->status" /></div>
                @endif
            </x-z.card>
        </div>
    </section>

    <section class="z-section">
        <div><h2>{{ __('تفاصيل الاشتراك') }}</h2><p class="z-section-hint">{{ __('الباقة والخصومات المطبقة') }}</p></div>
        <div class="z-grid-main">
            <x-z.card title="الباقة">
                <div class="app-kv"><span>{{ __('الباقة') }}</span><span>{{ $invoice->feePlan?->name ?? '—' }}</span></div>
                <div class="app-kv"><span>{{ __('الفترة') }}</span><span class="z-num">{{ $invoice->period ?? '—' }}</span></div>
                @if ($invoice->notes)
                    <div class="app-kv"><span>{{ __('ملاحظات') }}</span><small class="app-muted">{{ $invoice->notes }}</small></div>
                @endif
            </x-z.card>

            <x-z.card title="طريقة السداد">
                <small class="app-muted">{{ __('يمكنك السداد في مقر الروضة نقداً أو بالتحويل البنكي أو بالبطاقة — تُصدر إدارة الروضة سند قبض لكل دفعة') }}</small>
            </x-z.card>
        </div>
    </section>
@endsection
