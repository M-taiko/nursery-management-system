@extends('layouts.app')

@section('title', 'مسير الرواتب')

@section('content')
    <x-z.page-head title="مسير الرواتب" desc="توليد المسير الشهري وصرف الرواتب">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.payroll.generate') }}" class="app-inline-form">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <button class="z-btn" type="submit"><i class="pi pi-bolt"></i><span>توليد مسير {{ $period }}</span></button>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الشهر</span>
                            <input class="z-input z-input-sm z-list-toolbar-control" type="month" name="period" value="{{ $period }}" aria-label="الشهر">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-calendar"></i><span>عرض</span></button>
                </div>
            </form>
        </div>

        <div class="z-kpi-grid" style="margin-top:16px">
            <x-z.kpi label="موظفو المسير" :value="$payments->count()" tone="blue" icon="pi-users" />
            <x-z.kpi label="إجمالي الصافي" :value="compact_number($draftTotal + $paidTotal)" :unit="tenant()->currency" :exact="money($draftTotal + $paidTotal)" tone="violet" icon="pi-wallet" />
            <x-z.kpi label="بانتظار الصرف" :value="compact_number($draftTotal)" :unit="tenant()->currency" :exact="money($draftTotal)" tone="amber" icon="pi-clock" />
            <x-z.kpi label="مصروف" :value="compact_number($paidTotal)" :unit="tenant()->currency" :exact="money($paidTotal)" tone="emerald" icon="pi-check-circle" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($payments->isEmpty())
                <x-z.empty icon="pi-wallet" title="لا مسير لشهر {{ $period }}" hint="اضغط «توليد مسير» لحساب رواتب الشهر" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الموظف') }}</th>
                            <th class="is-num">{{ __('الأساسي') }}</th>
                            <th class="is-num">{{ __('الخصومات') }}</th>
                            <th class="is-num">{{ __('خصم الغياب') }}</th>
                            <th class="is-num">{{ __('الصافي') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            @php($dialogId = 'pay-dlg-' . $payment->id)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $payment->user?->initials }}</span>
                                            <div>
                                                <span>{{ $payment->user?->name }}</span>
                                                <small class="app-muted">{{ __($payment->user?->roles->first()?->name ?? '') }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($payment->base_salary) }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ (float) $payment->penalties > 0 ? money($payment->penalties) : '—' }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ (float) $payment->absence_deduction > 0 ? money($payment->absence_deduction) : '—' }}</div></td>
                                <td class="is-num z-num" style="font-weight:700"><div class="z-cell">{{ money($payment->net_salary) }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        <x-z.status :value="$payment->status" />
                                        @if ($payment->status === 'paid')
                                            <small class="app-muted">{{ $payment->paid_on?->format('Y-m-d') }} · {{ label($payment->payment_method) }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @if ($payment->status !== 'paid')
                                            @can('manage payroll')
                                                <button type="button" class="z-btn z-btn-sm" data-zad-dialog-open="{{ $dialogId }}"><i class="pi pi-send"></i><span>صرف</span></button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            @if ($payment->status !== 'paid')
                                @can('manage payroll')
                                    <div class="z-dialog-mask" id="{{ $dialogId }}">
                                        <div class="z-dialog" role="dialog" aria-modal="true">
                                            <div class="z-dialog-head">
                                                <span class="z-dialog-title">صرف راتب {{ $payment->user?->name }}</span>
                                                <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                                            </div>
                                            <form method="POST" action="{{ route('admin.payroll.pay', $payment) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="z-dialog-body app-form-grid">
                                                    <div class="app-col-span-2"><span>الصافي المستحق:</span> <strong class="z-num">{{ money($payment->net_salary) }}</strong></div>
                                                    <x-z.field label="تاريخ الصرف" name="paid_on" type="date" :value="old('paid_on', now()->toDateString())" required />
                                                    <x-z.select label="طريقة الصرف" name="payment_method" :options="['cash' => 'نقدي', 'bank_transfer' => 'تحويل بنكي']" selected="cash" required />
                                                    <div class="app-col-span-2">
                                                        <x-z.textarea label="ملاحظات" name="notes" :value="old('notes')" />
                                                    </div>
                                                </div>
                                                <div class="z-dialog-foot">
                                                    <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>{{ __('إلغاء') }}</span></button>
                                                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>تأكيد الصرف</span></button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endcan
                            @endif
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
