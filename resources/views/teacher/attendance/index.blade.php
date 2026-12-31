@extends('layouts.app')

@section('title', 'حضور فصولي')

@section('content')
    <x-z.page-head title="حضور فصولي" desc="تسجيل حضور وخروج أطفال فصولي اليوم" />

    <section class="z-section">
        <div><h2>{{ __('ملخص اليوم') }}</h2><p class="z-section-hint">{{ now()->translatedFormat('l d F Y') }}</p></div>
        <div class="z-kpi-grid">
            <x-z.kpi label="حاضرون" :value="$present" tone="emerald" icon="pi-check-circle" :foot="$inside . ' داخل الروضة'" />
            <x-z.kpi label="غائبون" :value="$absent" tone="rose" icon="pi-times-circle" />
            <x-z.kpi label="لم يُسجل" :value="$not_recorded" tone="amber" icon="pi-question-circle" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($children->isEmpty())
                <x-z.empty icon="pi-users" title="لا أطفال في فصولك" />
            @else
                <x-z.toolbar-search :placeholder="__('attendance.search')">
                    <x-slot:actions>
                        <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-search"></i><span>{{ __('attendance.search_button') }}</span></button>
                    </x-slot:actions>
                </x-z.toolbar-search>
                @if ($rows->isEmpty())
                    <x-z.empty icon="pi-users" />
                @else
                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-num">{{ __('دخول → خروج') }}</th>
                            <th class="is-actions">{{ __('تسجيل') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $child)
                            @php($attendance = $child->todayAttendance)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $child->initials }}</span>
                                            <div>
                                                <span>{{ $child->name }}</span>
                                                <small class="app-muted">{{ $child->classroom?->name }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($attendance)
                                            @if ($attendance->check_in_at && ! $attendance->check_out_at)
                                                <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>داخل الروضة</span>
                                            @elseif ($attendance->check_out_at)
                                                <span class="z-tag z-tag-info"><i class="pi pi-home"></i>غادر</span>
                                            @else
                                                <x-z.status :value="$attendance->status" />
                                            @endif
                                        @else
                                            <span class="z-tag"><i class="pi pi-question-circle"></i>لم يُسجل</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-num z-num">
                                    <div class="z-cell">
                                        @if ($attendance?->check_in_at)
                                            <span class="z-ltr-text" dir="ltr">{{ $attendance->check_in_at->format('H:i') }} → {{ $attendance->check_out_at?->format('H:i') ?? '—' }}</span>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @if (! $attendance?->check_in_at)
                                            <form method="POST" action="{{ route('teacher.attendance.check-in') }}" class="app-inline-form">
                                                @csrf
                                                <input type="hidden" name="child_id" value="{{ $child->id }}">
                                                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-arrow-down-left"></i><span>دخول</span></button>
                                            </form>
                                        @elseif (! $attendance->check_out_at)
                                            <form method="POST" action="{{ route('teacher.attendance.check-out') }}" class="app-inline-form">
                                                @csrf
                                                <input type="hidden" name="child_id" value="{{ $child->id }}">
                                                <button class="z-btn z-btn-sm z-btn-outlined" type="submit"><i class="pi pi-arrow-up-right"></i><span>خروج</span></button>
                                            </form>
                                        @endif
                                        @if (! $attendance || in_array($attendance->status, ['present', 'late']))
                                            <form method="POST" action="{{ route('teacher.attendance.mark') }}" class="app-inline-form">
                                                @csrf
                                                <input type="hidden" name="child_id" value="{{ $child->id }}">
                                                <input type="hidden" name="status" value="absent">
                                                <button class="z-btn z-btn-sm z-btn-outlined" type="submit" data-zad-tooltip="تسجيل غياب" aria-label="تسجيل غياب"><i class="pi pi-times-circle"></i></button>
                                            </form>
                                        @else
                                            {{-- A marked absence stays correctable until the day sheet is closed. --}}
                                            <form method="POST" action="{{ route('teacher.attendance.mark') }}" class="app-inline-form">
                                                @csrf
                                                <input type="hidden" name="child_id" value="{{ $child->id }}">
                                                <input type="hidden" name="status" value="present">
                                                <button class="z-btn z-btn-sm z-btn-outlined" type="submit" data-zad-tooltip="تصحيح إلى حضور" aria-label="تصحيح إلى حضور"><i class="pi pi-check-circle"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            @endif
        </div>
    </section>
@endsection
