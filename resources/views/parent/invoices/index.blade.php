@extends('layouts.app')

@section('title', 'فواتيري')

@section('content')
    <x-z.page-head title="فواتيري" desc="فواتير اشتراكات أبنائي ومدفوعاتها" />

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="z-list-toolbar-filters">
                    <nav class="z-seg z-seg-sm" aria-label="الحالة">
                        <a class="z-seg-item {{ $status === null ? 'is-checked' : '' }}" href="{{ route('parent.invoices.index', ['child' => request('child')]) }}" @if ($status === null) aria-current="page" @endif><span>الكل</span></a>
                        <a class="z-seg-item {{ $status === 'pending' ? 'is-checked' : '' }}" href="{{ route('parent.invoices.index', ['status' => 'pending', 'child' => request('child')]) }}" @if ($status === 'pending') aria-current="page" @endif><span><i class="pi pi-clock"></i>غير مسددة</span></a>
                        <a class="z-seg-item {{ $status === 'overdue' ? 'is-checked' : '' }}" href="{{ route('parent.invoices.index', ['status' => 'overdue', 'child' => request('child')]) }}" @if ($status === 'overdue') aria-current="page" @endif><span><i class="pi pi-exclamation-triangle"></i>متأخرة</span></a>
                        <a class="z-seg-item {{ $status === 'paid' ? 'is-checked' : '' }}" href="{{ route('parent.invoices.index', ['status' => 'paid', 'child' => request('child')]) }}" @if ($status === 'paid') aria-current="page" @endif><span><i class="pi pi-check-circle"></i>مسددة</span></a>
                    </nav>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الابن/الابنة</span>
                        <select class="z-input z-input-sm z-list-toolbar-control" name="child">
                            <option value="">{{ __('كل الأبناء') }}</option>
                            @foreach ($children as $child)
                                <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
                    <span class="z-badge">{{ $invoices->total() }}</span>
                </div>
            </form>

            @if ($invoices->isEmpty())
                <x-z.empty icon="pi-receipt" title="لا فواتير" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الرقم') }}</th>
                            <th>{{ __('الابن/الابنة') }}</th>
                            <th>{{ __('الفترة') }}</th>
                            <th class="is-num">{{ __('الإجمالي') }}</th>
                            <th class="is-num">{{ __('المسدد') }}</th>
                            <th class="is-num">{{ __('المتبقي') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $invoice->invoice_number }}</div></td>
                                <td><div class="z-cell">{{ $invoice->child?->name }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $invoice->period }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($invoice->total) }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($invoice->paid_amount) }}</div></td>
                                <td class="is-num z-num" style="font-weight:700"><div class="z-cell">{{ money($invoice->remaining_amount) }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$invoice->status" /></div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('parent.invoices.show', $invoice) }}" data-zad-tooltip="{{ __('عرض') }}"><i class="pi pi-eye"></i></a>
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('parent.invoices.print', $invoice) }}" data-zad-tooltip="{{ __('طباعة') }}"><i class="pi pi-print"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $invoices->links() }}
            @endif
        </div>
    </section>
@endsection
