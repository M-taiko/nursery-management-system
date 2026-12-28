@extends('layouts.app')

@section('title', 'سندات القبض والصرف')

@section('content')
    <x-z.page-head title="سندات القبض والصرف" desc="كل الحركات النقدية المسجلة في النظام">
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.vouchers.create') }}"><i class="pi pi-plus"></i><span>سند جديد</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-search">
                    <div class="z-field">
                        <i class="pi pi-search"></i>
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="رقم السند أو الطرف…">
                    </div>
                </div>
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">النوع</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="type" aria-label="النوع">
                                <option value="">{{ __('كل السندات') }}</option>
                                <option value="receipt" @selected(request('type') === 'receipt')>قبض</option>
                                <option value="payment" @selected(request('type') === 'payment')>صرف</option>
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $vouchers->total() }}</span>
                </div>
            </form>

            @if ($vouchers->isEmpty())
                <x-z.empty icon="pi-file" title="لا سندات" hint="سندات القبض تُنشأ تلقائياً مع تحصيل الفواتير" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الرقم') }}</th>
                            <th>{{ __('النوع') }}</th>
                            <th>{{ __('الطرف') }}</th>
                            <th class="is-num">{{ __('المبلغ') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('الطريقة') }}</th>
                            <th class="is-wrap">{{ __('الوصف') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($vouchers as $voucher)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $voucher->number }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$voucher->type" /></div></td>
                                <td><div class="z-cell">{{ $voucher->party_name }}</div></td>
                                <td class="is-num z-num" @if ($voucher->type === 'receipt') style="color:var(--z-good-text)" @else style="color:var(--z-bad-text)" @endif><div class="z-cell">{{ money($voucher->amount) }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $voucher->voucher_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell">{{ label($voucher->payment_method) }}</div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $voucher->description }}</small></div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.vouchers.print', $voucher) }}" target="_blank" data-zad-tooltip="طباعة السند"><i class="pi pi-print"></i></a>
                                        @can('manage vouchers')
                                            <x-z.delete :action="route('admin.vouchers.destroy', $voucher)" :name="'السند ' . $voucher->number" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $vouchers->links() }}
            @endif
        </div>
    </section>
@endsection
