@extends('layouts.app')

@section('title', 'سجل الرعاية اليومي')

@section('content')
    <x-z.page-head title="سجل الرعاية اليومي" desc="الوجبات والقيلولة — يسجله المعلمون والمشرفون">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">التاريخ</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="date" value="{{ $date }}" aria-label="التاريخ">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-calendar"></i><span>عرض</span></button>
                </div>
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
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الفطور') }}</th>
                            <th>{{ __('الغداء') }}</th>
                            <th>{{ __('السناك') }}</th>
                            <th>{{ __('القيلولة') }}</th>
                            <th class="is-wrap">{{ __('ملاحظات') }}</th>
                            <th>{{ __('بواسطة') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $log->child?->initials }}</span>
                                            <div>
                                                <span>{{ $log->child?->name }}</span>
                                                <small class="app-muted">{{ $log->child?->classroom?->name }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="z-cell">{{ $log->breakfast ? label($log->breakfast_rating) : '—' }}</div></td>
                                <td><div class="z-cell">{{ $log->lunch ? label($log->lunch_rating) : '—' }}</div></td>
                                <td><div class="z-cell">{{ $log->snack ? label($log->snack_rating) : '—' }}</div></td>
                                <td class="z-num">
                                    <div class="z-cell">
                                        @if ($log->nap_start)
                                            <span class="z-ltr-text" dir="ltr">{{ $log->nap_start->format('H:i') }} → {{ $log->nap_end?->format('H:i') ?? '—' }}</span>
                                            @if ($log->nap_minutes)
                                                <small class="app-muted">({{ $log->nap_minutes }} د)</small>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </div>
                                </td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $log->notes }}</small></div></td>
                                <td><div class="z-cell">{{ $log->recorder?->name ?? '—' }}</div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
