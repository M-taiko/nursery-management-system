@extends('layouts.app')

@section('title', 'حضور أبنائي')

@section('content')
    <x-z.page-head title="حضور أبنائي" desc="سجل الحضور والانصراف اليومي">
        <x-slot:actions>
            <form method="GET" class="z-toolbar" style="margin:0">
                <select class="z-input z-input-sm" name="child" aria-label="الطفل">
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                    @endforeach
                </select>
                <input class="z-input z-input-sm" type="month" name="month" value="{{ $month }}" aria-label="الشهر">
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($attendances->isEmpty())
                <x-z.empty icon="pi-verified" title="لا سجلات حضور" hint="لا حضور في {{ $month }} ضمن هذه التصفية" />
            @else
                <div class="z-table-scroll">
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
                                    <td class="z-num">{{ $attendance->attendance_date->format('Y-m-d') }}</td>
                                    <td>{{ $attendance->child?->name }}</td>
                                    <td><x-z.status :value="$attendance->status" /></td>
                                    <td class="is-num z-num">
                                        <span dir="ltr">{{ $attendance->check_in_at?->format('H:i') ?? '—' }} → {{ $attendance->check_out_at?->format('H:i') ?? '—' }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $attendances->links() }}
            @endif
        </div>
    </section>
@endsection
