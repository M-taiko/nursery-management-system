@extends('layouts.app')

@section('title', 'فواتيري')

@section('content')
    <x-z.page-head title="فواتيري" desc="فواتير اشتراكات أبنائي ومدفوعاتها" />

    <section class="z-section">
        <div class="z-table-wrap">
            <div class="z-toolbar">
                <a class="z-btn z-btn-sm {{ $status === null ? '' : 'z-btn-outlined' }}" href="{{ route('parent.invoices.index') }}"><span>الكل</span></a>
                <a class="z-btn z-btn-sm {{ $status === 'pending' ? '' : 'z-btn-outlined' }}" href="{{ route('parent.invoices.index', ['status' => 'pending']) }}"><i class="pi pi-clock"></i><span>غير مسددة</span></a>
                <a class="z-btn z-btn-sm {{ $status === 'overdue' ? '' : 'z-btn-outlined' }}" href="{{ route('parent.invoices.index', ['status' => 'overdue']) }}"><i class="pi pi-exclamation-triangle"></i><span>متأخرة</span></a>
                <a class="z-btn z-btn-sm {{ $status === 'paid' ? '' : 'z-btn-outlined' }}" href="{{ route('parent.invoices.index', ['status' => 'paid']) }}"><i class="pi pi-check-circle"></i><span>مسددة</span></a>
                <form method="GET" class="z-toolbar-item" style="margin:0">
                    <select class="z-input z-input-sm" name="child" aria-label="الطفل">
                        <option value="">{{ __('كل الأبناء') }}</option>
                        @foreach ($children as $child)
                            <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="status" value="{{ $status }}">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
                </form>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $invoices->total() }}</span>
            </div>

            @if ($invoices->isEmpty())
                <x-z.empty icon="pi-receipt" title="لا فواتير" />
            @else
                <div class="z-table-scroll">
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
                                    <td class="z-num">{{ $invoice->invoice_number }}</td>
                                    <td>{{ $invoice->child?->name }}</td>
                                    <td class="z-num">{{ $invoice->period }}</td>
                                    <td class="is-num z-num">{{ money($invoice->total) }}</td>
                                    <td class="is-num z-num">{{ money($invoice->paid_amount) }}</td>
                                    <td class="is-num z-num" style="font-weight:700">{{ money($invoice->remaining_amount) }}</td>
                                    <td><x-z.status :value="$invoice->status" /></td>
                                    <td class="is-actions">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('parent.invoices.show', $invoice) }}" data-zad-tooltip="{{ __('عرض') }}"><i class="pi pi-eye"></i></a>
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('parent.invoices.print', $invoice) }}" data-zad-tooltip="{{ __('طباعة') }}"><i class="pi pi-print"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $invoices->links() }}
            @endif
        </div>
    </section>
@endsection
