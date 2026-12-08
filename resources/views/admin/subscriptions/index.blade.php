@extends('layouts.app')

@section('title', 'اشتراكات الأطفال')

@section('content')
    <x-z.page-head title="اشتراكات الأطفال" desc="الباقات النشطة والخدمات الإضافية والخصومات" />

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-toolbar">
                <div class="z-field">
                    <i class="pi pi-search"></i>
                    <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم الطفل…">
                </div>
                <select class="z-input z-input-sm" name="status" aria-label="الحالة">
                    <option value="">{{ __('كل الحالات') }}</option>
                    @foreach (['active', 'paused', 'expired', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ label($status) }}</option>
                    @endforeach
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                <span class="z-spacer"></span>
                <a class="z-btn z-btn-sm" href="{{ route('admin.subscriptions.create') }}"><i class="pi pi-plus"></i><span>اشتراك جديد</span></a>
            </form>

            @if ($subscriptions->isEmpty())
                <x-z.empty icon="pi-id-card" title="لا اشتراكات" hint="أنشئ اشتراكاً لطفل لتوليد فواتيره الشهرية" />
            @else
                <div class="z-table-scroll">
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
                                    <td><a class="z-link" href="{{ route('admin.children.show', $subscription->child) }}">{{ $subscription->child->name }}</a></td>
                                    <td>
                                        {{ $subscription->feePlan->name }}
                                        <small class="app-muted">{{ label($subscription->feePlan->attendance_type) }} · {{ label($subscription->feePlan->frequency) }}</small>
                                    </td>
                                    <td>
                                        @if ($subscription->items->isEmpty())
                                            <span class="app-muted">—</span>
                                        @else
                                            @foreach ($subscription->items as $item)
                                                <span class="z-tag">{{ $item->feeItem->name }}</span>
                                            @endforeach
                                        @endif
                                    </td>
                                    <td class="is-num z-num">{{ money($monthly) }}</td>
                                    <td class="z-num">
                                        <span dir="ltr">{{ $subscription->start_date->format('Y-m-d') }}@if ($subscription->end_date) → {{ $subscription->end_date->format('Y-m-d') }}@endif</span>
                                    </td>
                                    <td>
                                        <x-z.status :value="$subscription->status" />
                                        @if ((float) $subscription->discount_percent > 0)
                                            <span class="z-tag z-tag-info"><i class="pi pi-percentage"></i>{{ rtrim(rtrim(number_format((float) $subscription->discount_percent, 2), '0'), '.') }}%</span>
                                        @endif
                                    </td>
                                    <td class="is-actions">
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.subscriptions.edit', $subscription) }}" data-zad-tooltip="تعديل"><i class="pi pi-pencil"></i></a>
                                        @can('manage subscriptions')
                                            <x-z.delete :action="route('admin.subscriptions.destroy', $subscription)" :name="'اشتراك ' . $subscription->child->name" />
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $subscriptions->links() }}
            @endif
        </div>
    </section>
@endsection
