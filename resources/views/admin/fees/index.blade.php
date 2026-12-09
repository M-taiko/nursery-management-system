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
            <form method="GET" class="z-toolbar">
                <div class="z-field">
                    <i class="pi pi-search"></i>
                    <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم الطفل…">
                </div>
                <select class="z-input z-input-sm" name="status" aria-label="الحالة">
                    <option value="">{{ __('كل الحالات') }}</option>
                    @foreach (['pending', 'paid', 'partial', 'overdue', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ label($status) }}</option>
                    @endforeach
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                <a class="z-btn z-btn-sm z-btn-text" href="{{ route('admin.fees.overdue') }}"><i class="pi pi-exclamation-triangle"></i><span>المتأخرة</span></a>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $invoices->total() }}</span>
            </form>

            @if ($invoices->isEmpty())
                <x-z.empty icon="pi-receipt" title="لا فواتير" hint="أنشئ فاتورة يدوياً أو ولّد فواتير الشهر من الاشتراكات" />
            @else
                <div class="z-table-scroll">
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
                                    <td><a class="z-link z-num" href="{{ route('admin.fees.show', $invoice) }}">{{ $invoice->invoice_number }}</a></td>
                                    <td>
                                        <a class="z-link" href="{{ route('admin.children.show', $invoice->child) }}">{{ $invoice->child->name }}</a>
                                        @if ($invoice->period)<small class="app-muted z-num">{{ $invoice->period }}</small>@endif
                                    </td>
                                    <td>{{ $invoice->feePlan?->name ?? '—' }}</td>
                                    <td class="is-num z-num">{{ money($invoice->total) }}</td>
                                    <td class="is-num z-num">{{ money($invoice->remaining_amount) }}</td>
                                    <td class="z-num">{{ $invoice->due_date->format('Y-m-d') }}</td>
                                    <td><x-z.status :value="$invoice->isOverdue() ? 'overdue' : $invoice->status" /></td>
                                    <td class="is-actions">
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.fees.show', $invoice) }}" data-zad-tooltip="عرض"><i class="pi pi-eye"></i></a>
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.fees.print', $invoice) }}" data-zad-tooltip="طباعة"><i class="pi pi-print"></i></a>
                                        @can('manage invoices')
                                            <x-z.delete :action="route('admin.fees.destroy', $invoice)" :name="'الفاتورة ' . $invoice->invoice_number" />
                                        @endcan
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
