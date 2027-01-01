@extends('layouts.app')

@section('title', 'اشتراكات الأطفال')

@section('content')
    <x-z.page-head title="اشتراكات الأطفال" desc="الباقات النشطة والخدمات الإضافية والخصومات" />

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
                                @foreach (['active', 'paused', 'expired', 'cancelled'] as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ label($status) }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <a class="z-btn z-btn-sm" href="{{ route('admin.subscriptions.create') }}"><i class="pi pi-plus"></i><span>اشتراك جديد</span></a>
                </div>
            </form>

            @if ($subscriptions->isEmpty())
                <x-z.empty icon="pi-id-card" title="لا اشتراكات" hint="أنشئ اشتراكاً لطفل لتوليد فواتيره الشهرية" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الباقة') }}</th>
                            <th>{{ __('الخدمات') }}</th>
                            <th class="is-num">{{ __('الشهري المتوقع') }}</th>
                            <th>{{ __('المدة') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($subscriptions as $subscription)
                            @php($monthly = (float) $subscription->feePlan->amount + $subscription->items->sum('amount'))
                            <tr>
                                <td><div class="z-cell"><a class="z-link" href="{{ route('admin.children.show', $subscription->child) }}">{{ $subscription->child->name }}</a></div></td>
                                <td>
                                    <div class="z-cell">
                                        {{ $subscription->feePlan->name }}
                                        <small class="app-muted">{{ label($subscription->feePlan->attendance_type) }} · {{ label($subscription->feePlan->frequency) }}</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($subscription->items->isEmpty())
                                            <span class="app-muted">—</span>
                                        @else
                                            @foreach ($subscription->items as $item)
                                                <span class="z-tag">{{ $item->feeItem->name }}</span>
                                            @endforeach
                                        @endif
                                    </div>
                                </td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($monthly) }}</div></td>
                                <td class="z-num">
                                    <div class="z-cell">
                                        <span class="z-ltr-text" dir="ltr">{{ $subscription->start_date->format('Y-m-d') }}@if ($subscription->end_date) → {{ $subscription->end_date->format('Y-m-d') }}@endif</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        <x-z.status :value="$subscription->shown_status" />
                                        @if ((float) $subscription->discount_percent > 0)
                                            <span class="z-tag z-tag-info"><i class="pi pi-percentage"></i>{{ rtrim(rtrim(number_format((float) $subscription->discount_percent, 2), '0'), '.') }}%</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.subscriptions.edit', $subscription) }}" data-zad-tooltip="تعديل"><i class="pi pi-pencil"></i></a>
                                        @can('manage subscriptions')
                                            <x-z.delete :action="route('admin.subscriptions.destroy', $subscription)" :name="'اشتراك ' . $subscription->child->name" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $subscriptions->links() }}
            @endif
        </div>
    </section>
@endsection
