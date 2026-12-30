@extends('layouts.print')

@section('title', 'طباعة ' . $voucher->number)

@php($isReceipt = $voucher->type === 'receipt')
@php($nursery = tenant())

@section('content')
    <div class="z-page app-voucher {{ $isReceipt ? 'app-voucher--receipt' : 'app-voucher--payment' }}" style="padding:0">
        <header class="app-print-header">
            @if ($nursery?->logo_url)
                <img src="{{ $nursery->logo_url }}" alt="{{ $nursery->name }}" width="56" height="56" style="width:3.5rem;height:3.5rem;border-radius:var(--z-radius-md);object-fit:cover">
            @endif
            <div>
                <h2 style="margin:0">{{ $nursery?->name ?? 'الحضانة' }}</h2>
                <p class="app-muted" style="margin:.25rem 0 0">
                    @if ($nursery?->address)<span>{{ $nursery->address }}</span> · @endif
                    @if ($nursery?->phone)<span class="z-num" dir="ltr">{{ $nursery->phone }}</span>@endif
                </p>
            </div>
            <div class="app-voucher-title app-voucher-title--{{ $voucher->type }}">
                <h1>{{ $isReceipt ? 'سند قبض' : 'سند صرف' }}</h1>
                <p class="z-num" style="margin:.25rem 0 0">{{ $voucher->number }}</p>
            </div>
        </header>

        <div class="app-voucher-meta">
            <div><span class="app-muted">التاريخ</span><b class="z-num">{{ $voucher->voucher_date->format('Y-m-d') }}</b></div>
            <div><span class="app-muted">رقم السند</span><b class="z-num">{{ $voucher->number }}</b></div>
            <div><span class="app-muted">طريقة الدفع</span><b>{{ label($voucher->payment_method) }}</b></div>
            @if ($voucher->reference)
                <div><span class="app-muted">المرجع</span><b class="z-bidi-text" dir="auto">{{ $voucher->reference }}</b></div>
            @endif
        </div>

        <dl class="app-voucher-body">
            <div class="app-voucher-row">
                <dt>{{ $isReceipt ? 'استلمت من' : 'دفعت إلى' }}</dt>
                <dd><span class="z-bidi-text" dir="auto">{{ $voucher->party_name }}</span>
                    @if ($voucher->invoice?->child)<small class="app-muted"> — ولي أمر {{ $voucher->invoice->child->name }}</small>@endif
                </dd>
            </div>
            <div class="app-voucher-row">
                <dt>مبلغ وقدره</dt>
                <dd class="app-voucher-words">{{ App\Support\AmountInWords::money($voucher->amount, $nursery?->currency ?? 'EGP') }}</dd>
            </div>
            <div class="app-voucher-row">
                <dt>{{ $isReceipt ? 'وذلك عن' : ' وذلك مقابل' }}</dt>
                <dd><span class="z-bidi-text" dir="auto">{{ $voucher->description ?? ($voucher->invoice ? 'الفاتورة ' . $voucher->invoice->invoice_number : '—') }}</span>
                    @if ($voucher->invoice)<small class="app-muted"> · الفاتورة <span class="z-num">{{ $voucher->invoice->invoice_number }}</span> — {{ $voucher->invoice->child?->name }}</small>@endif
                </dd>
            </div>
            <div class="app-voucher-row app-voucher-row--amount">
                <dt>المبلغ</dt>
                <dd><b class="z-num app-voucher-amount">{{ money($voucher->amount, $nursery?->currency ?? 'EGP') }}</b></dd>
            </div>
        </dl>

        <footer class="app-print-signatures app-voucher-signatures">
            <div><span>{{ $isReceipt ? 'توقيع المستلم (المحاسب)' : 'توقيع المستلم' }}</span></div>
            <div><span>{{ $isReceipt ? 'توقيع المسلم (الطرف)' : 'توقيع المحاسب' }}</span></div>
            <div><span>المدير المالي</span></div>
            <div><span>ختم {{ $nursery?->name ?? 'الحضانة' }}</span></div>
        </footer>

        <p class="app-muted z-num" style="margin-top:1rem;text-align:center;font-size:.8rem">سُجّل بواسطة {{ $voucher->recorder?->name ?? '—' }} · {{ $voucher->created_at?->format('Y-m-d H:i') }}</p>
    </div>
@endsection

@push('styles')
    <style>
        .app-print-header { display: flex; gap: 1rem; align-items: center; justify-content: space-between; }
        .app-print-signatures { display: flex; justify-content: space-between; margin-top: 3rem; }
        .app-print-signatures > div { width: 12rem; border-top: 1px solid var(--z-border); padding-top: .5rem; text-align: center; color: var(--z-muted); }

        .app-voucher-title { text-align: end; padding-inline-end: .25rem; border-inline-end: 6px solid var(--z-primary); }
        .app-voucher-title h1 { margin: 0; font-size: 1.75rem; color: var(--z-primary); }
        .app-voucher-title--payment { border-color: var(--z-bad-text); }
        .app-voucher-title--payment h1 { color: var(--z-bad-text); }

        .app-voucher-meta { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; margin-top: 1.25rem; padding: .75rem 1rem; background: var(--z-ground); border-radius: var(--z-radius-md); }
        .app-voucher-meta > div { display: flex; gap: .5rem; }

        .app-voucher-body { margin: 1.25rem 0 0; border: 1px solid var(--z-border); border-radius: var(--z-radius-md); }
        .app-voucher-row { display: grid; grid-template-columns: 11rem 1fr; gap: .75rem; padding: .85rem 1rem; border-bottom: 1px solid var(--z-border); }
        .app-voucher-row:last-child { border-bottom: 0; }
        .app-voucher-row dt { color: var(--z-muted); font-weight: 600; }
        .app-voucher-row dd { margin: 0; }
        .app-voucher-words { font-weight: 600; }
        .app-voucher-row--amount { background: var(--z-ground); }
        .app-voucher-amount { font-size: 1.5rem; font-weight: 700; color: var(--z-primary); }
        .app-voucher--payment .app-voucher-amount { color: var(--z-bad-text); }

        .app-voucher-signatures > div { width: 9rem; }
    </style>
@endpush
