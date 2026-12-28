@extends('layouts.app')

@section('title', 'حضور أبنائي')

@section('content')
    <x-z.page-head title="حضور أبنائي" desc="سجل الحضور والانصراف اليومي">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الطفل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="child" aria-label="الطفل">
                                @foreach ($children as $child)
                                    <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الشهر</span>
                            <input class="z-input z-input-sm z-list-toolbar-control" type="month" name="month" value="{{ $month }}" aria-label="الشهر">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
                </div>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($attendances->isEmpty())
                <x-z.empty icon="pi-verified" title="لا سجلات حضور" hint="لا حضور في {{ $month }} ضمن هذه التصفية" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-num">{{ __('دخول → خروج') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $attendance)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $attendance->attendance_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell">{{ $attendance->child?->name }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$attendance->status" /></div></td>
                                <td class="is-num z-num">
                                    <div class="z-cell">
                                        <span class="z-ltr-text" dir="ltr">{{ $attendance->check_in_at?->format('H:i') ?? '—' }} → {{ $attendance->check_out_at?->format('H:i') ?? '—' }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $attendances->links() }}
            @endif
        </div>
    </section>
@endsection
