@extends('layouts.app')

@section('title', 'الفواتير')

@section('content')
    <x-z.page-head title="الفواتير" desc="فواتير الاشتراكات والتحصيلات لكل الأطفال">
        @can('manage invoices')
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.fees.create') }}"><i class="pi pi-plus"></i><span>فاتورة يدوية</span></a>
            <form method="POST" action="{{ route('admin.fees.generate') }}" class="app-inline-form">
                @csrf
                <input type="hidden" name="month" value="{{ now()->format('Y-m') }}">
                <button type="submit" class="z-btn z-btn-secondary"><i class="pi pi-bolt"></i><span>توليد فواتير {{ now()->translatedFormat('F Y') }}</span></button>
            </form>
        </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-search">
                    <div class="z-field">
                        <i class="pi pi-search"></i>
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم الطفل…">
                    </div>
                </div>
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الحالة</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="status" aria-label="الحالة">
                                <option value="">{{ __('كل الحالات') }}</option>
                                @foreach (['pending', 'paid', 'partial', 'overdue', 'cancelled'] as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ label($status) }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <a class="z-btn z-btn-sm z-btn-text" href="{{ route('admin.fees.overdue') }}"><i class="pi pi-exclamation-triangle"></i><span>المتأخرة</span></a>
                    <span class="z-badge">{{ $invoices->total() }}</span>
                </div>
            </form>

            @if ($invoices->isEmpty())
                <x-z.empty icon="pi-receipt" title="لا فواتير" hint="أنشئ فاتورة يدوياً أو ولّد فواتير الشهر من الاشتراكات" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الفاتورة') }}</th>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الباقة') }}</th>
                            <th class="is-num">{{ __('الإجمالي') }}</th>
                            <th class="is-num">{{ __('المتبقي') }}</th>
                            <th>{{ __('الاستحقاق') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td><div class="z-cell"><a class="z-link z-num" href="{{ route('admin.fees.show', $invoice) }}">{{ $invoice->invoice_number }}</a></div></td>
                                <td>
                                    <div class="z-cell">
                                        <a class="z-link" href="{{ route('admin.children.show', $invoice->child) }}">{{ $invoice->child->name }}</a>
                                        @if ($invoice->period)<small class="app-muted z-num">{{ $invoice->period }}</small>@endif
                                    </div>
                                </td>
                                <td><div class="z-cell">{{ $invoice->feePlan?->name ?? '—' }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($invoice->total) }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($invoice->remaining_amount) }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $invoice->due_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$invoice->isOverdue() ? 'overdue' : $invoice->status" /></div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.fees.show', $invoice) }}" data-zad-tooltip="عرض"><i class="pi pi-eye"></i></a>
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.fees.print', $invoice) }}" data-zad-tooltip="طباعة"><i class="pi pi-print"></i></a>
                                        @include('admin.fees._share-button', ['invoice' => $invoice])
                                        @can('manage invoices')
                                            <x-z.delete :action="route('admin.fees.destroy', $invoice)" :name="'الفاتورة ' . $invoice->invoice_number" />
                                        @endcan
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
