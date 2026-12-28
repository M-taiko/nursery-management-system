@extends('layouts.app')

@section('title', 'حضور الموظفين')

@section('content')
    <x-z.page-head title="حضور الموظفين" desc="تسجيل حضور وانصراف فريق العمل يومياً">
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
            <x-z.kpi label="حاضر" :value="$summary['present']" tone="emerald" icon="pi-check-circle" />
            <x-z.kpi label="متأخر" :value="$summary['late']" tone="amber" icon="pi-clock" />
            <x-z.kpi label="غائب" :value="$summary['absent']" tone="rose" icon="pi-times-circle" />
            <x-z.kpi label="لم يُسجل" :value="$summary['unmarked']" tone="slate" icon="pi-question-circle" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($staff->isEmpty())
                <x-z.empty icon="pi-users" title="لا موظفين" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الموظف') }}</th>
                            <th>{{ __('الدور') }}</th>
                            <th>{{ __('المسجل اليوم') }}</th>
                            <th>{{ __('الحضور / الانصراف') }}</th>
                            <th>{{ __('تحديث التسجيل') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            @php($record = $records->get($member->id))
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $member->initials }}</span>
                                            <div>
                                                <span>{{ $member->name }}</span>
                                                <small class="app-muted">{{ $member->job_title ?? $member->branch?->name }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="z-cell"><span class="z-tag z-tag-info">{{ __($member->roles->first()?->name ?? '—') }}</span></div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($record)
                                            <x-z.status :value="$record->status" />
                                        @else
                                            <span class="z-tag"><i class="pi pi-question-circle"></i>لم يُسجل</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="z-num">
                                    <div class="z-cell">
                                        @if ($record?->check_in_at)
                                            <span class="z-ltr-text" dir="ltr">{{ $record->check_in_at->format('H:i') }} → {{ $record->check_out_at?->format('H:i') ?? '—' }}</span>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        <form method="POST" action="{{ route('admin.staff.attendance.mark') }}" class="app-inline-form">
                                            @csrf
                                            <input type="hidden" name="user_id" value="{{ $member->id }}">
                                            <input type="hidden" name="date" value="{{ $date }}">
                                            <select class="z-input z-input-sm" name="status" aria-label="الحالة">
                                                <option value="present" @selected($record?->status === 'present')>حاضر</option>
                                                <option value="late" @selected($record?->status === 'late')>متأخر</option>
                                                <option value="absent" @selected($record?->status === 'absent')>غائب</option>
                                            </select>
                                            <input class="z-input z-input-sm" type="time" name="check_in_at" value="{{ $record?->check_in_at?->format('H:i') }}" aria-label="وقت الحضور">
                                            <input class="z-input z-input-sm" type="time" name="check_out_at" value="{{ $record?->check_out_at?->format('H:i') }}" aria-label="وقت الانصراف">
                                            <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-check"></i><span>حفظ</span></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
