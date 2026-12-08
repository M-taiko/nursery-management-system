@extends('layouts.app')

@section('title', 'أبنائي')

@section('content')
    <x-z.page-head title="أبنائي" desc="نظرة سريعة على كل طفل اليوم" />

    <section class="z-section">
        @if ($children->isEmpty())
            <x-z.empty icon="pi-users" title="لا أبناء مسجلين" hint="تواصل مع إدارة الروضة لتسجيل طفلك" />
        @else
            <div class="app-cards-grid">
                @foreach ($children as $child)
                    <x-z.card>
                        <div class="app-child-card-head">
                            <span class="app-avatar">{{ $child->initials }}</span>
                            <div>
                                <a class="z-link" href="{{ route('parent.children.show', $child) }}">{{ $child->name }}</a>
                                <small class="app-muted">{{ $child->classroom?->name ?? 'بدون فصل' }} · {{ $child->age_label }}</small>
                            </div>
                            @if ($child->todayAttendance?->check_in_at && ! $child->todayAttendance?->check_out_at)
                                <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>داخل الروضة</span>
                            @elseif ($child->todayAttendance?->check_out_at)
                                <span class="z-tag z-tag-info"><i class="pi pi-home"></i>غادر</span>
                            @endif
                        </div>

                        <div class="app-kv">
                            <span>{{ __('المرحلة') }}</span>
                            <span>{{ $child->stage?->name ?? '—' }}</span>
                        </div>
                        <div class="app-kv">
                            <span>{{ __('الاشتراك') }}</span>
                            @if ($child->activeSubscription)
                                <span>{{ $child->activeSubscription->status ? label($child->activeSubscription->status) : '—' }}@if ($child->activeSubscription->end_date) <span class="z-num">· {{ $child->activeSubscription->end_date->format('Y-m-d') }}</span>@endif</span>
                            @else
                                <span class="app-muted">—</span>
                            @endif
                        </div>
                        @if ($child->todayAttendance?->check_in_at)
                            <div class="app-kv">
                                <span>{{ __('دخول اليوم') }}</span>
                                <span class="z-num">{{ $child->todayAttendance->check_in_at->format('H:i') }}</span>
                            </div>
                        @endif

                        <div class="z-card-actions">
                            <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('parent.attendance.index', ['child' => $child->id]) }}"><i class="pi pi-verified"></i><span>الحضور</span></a>
                            <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('parent.evaluations.index', ['child' => $child->id]) }}"><i class="pi pi-star"></i><span>التقييمات</span></a>
                            <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('parent.invoices.index', ['child' => $child->id]) }}"><i class="pi pi-receipt"></i><span>الفواتير</span></a>
                        </div>
                    </x-z.card>
                @endforeach
            </div>
        @endif
    </section>
@endsection
