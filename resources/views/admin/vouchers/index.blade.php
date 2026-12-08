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
            <form method="GET" class="z-toolbar">
                <div class="z-field">
                    <i class="pi pi-search"></i>
                    <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="رقم السند أو الطرف…">
                </div>
                <select class="z-input z-input-sm" name="type" aria-label="النوع">
                    <option value="">{{ __('كل السندات') }}</option>
                    <option value="receipt" @selected(request('type') === 'receipt')>قبض</option>
                    <option value="payment" @selected(request('type') === 'payment')>صرف</option>
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $vouchers->total() }}</span>
            </form>

            @if ($vouchers->isEmpty())
                <x-z.empty icon="pi-file" title="لا سندات" hint="سندات القبض تُنشأ تلقائياً مع تحصيل الفواتير" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الرقم') }}</th>
                                <th>{{ __('النوع') }}</th>
                                <th>{{ __('الطرف') }}</th>
                                <th class="is-num">{{ __('المبلغ') }}</th>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('الطريقة') }}</th>
                                <th>{{ __('الوصف') }}</th>
                                <th class="is-actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($vouchers as $voucher)
                                <tr>
                                    <td class="z-num">{{ $voucher->number }}</td>
                                    <td><x-z.status :value="$voucher->type" /></td>
                                    <td>{{ $voucher->party_name }}</td>
                                    <td class="is-num z-num" @if ($voucher->type === 'receipt') style="color:var(--z-good-text)" @else style="color:var(--z-bad-text)" @endif>{{ money($voucher->amount) }}</td>
                                    <td class="z-num">{{ $voucher->voucher_date->format('Y-m-d') }}</td>
                                    <td>{{ label($voucher->payment_method) }}</td>
                                    <td><small class="app-muted">{{ $voucher->description }}</small></td>
                                    <td class="is-actions">
                                        @can('manage vouchers')
                                            <x-z.delete :action="route('admin.vouchers.destroy', $voucher)" :name="'السند ' . $voucher->number" />
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $vouchers->links() }}
            @endif
        </div>
    </section>
@endsection
