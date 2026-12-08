@extends('layouts.app')

@section('title', 'سجل الرعاية اليومي')

@section('content')
    <x-z.page-head title="سجل الرعاية اليومي" desc="الوجبات والقيلولة — يسجله المعلمون والمشرفون">
        <x-slot:actions>
            <form method="GET" class="z-toolbar" style="margin:0">
                <input class="z-input z-input-sm" type="date" name="date" value="{{ $date }}" aria-label="التاريخ">
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-calendar"></i><span>عرض</span></button>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div><h2>{{ __('ملخص اليوم') }}</h2><p class="z-section-hint">{{ $date }}</p></div>
        <div class="z-kpi-grid">
            <x-z.kpi label="سجلات اليوم" :value="$logged" tone="blue" icon="pi-clipboard" />
            <x-z.kpi label="أطفال نشطون" :value="$expected" tone="violet" icon="pi-users" />
            <x-z.kpi label="نسبة الاكتمال" :value="$expected > 0 ? round($logged / $expected * 100) . '%' : '—'" tone="emerald" icon="pi-verified" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($logs->isEmpty())
                <x-z.empty icon="pi-clipboard" title="لا سجلات لـ {{ $date }}" hint="تُسجَّل الرعاية من واجهة المعلمين" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الطفل') }}</th>
                                <th>{{ __('الفطور') }}</th>
                                <th>{{ __('الغداء') }}</th>
                                <th>{{ __('السناك') }}</th>
                                <th>{{ __('القيلولة') }}</th>
                                <th>{{ __('ملاحظات') }}</th>
                                <th>{{ __('بواسطة') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td>
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $log->child?->initials }}</span>
                                            <div>
                                                <span>{{ $log->child?->name }}</span>
                                                <small class="app-muted">{{ $log->child?->classroom?->name }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $log->breakfast ? label($log->breakfast_rating) : '—' }}</td>
                                    <td>{{ $log->lunch ? label($log->lunch_rating) : '—' }}</td>
                                    <td>{{ $log->snack ? label($log->snack_rating) : '—' }}</td>
                                    <td class="z-num">
                                        @if ($log->nap_start)
                                            <span dir="ltr">{{ $log->nap_start->format('H:i') }} → {{ $log->nap_end?->format('H:i') ?? '—' }}</span>
                                            @if ($log->nap_minutes)
                                                <small class="app-muted">({{ $log->nap_minutes }} د)</small>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td><small class="app-muted">{{ $log->notes }}</small></td>
                                    <td>{{ $log->recorder?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
