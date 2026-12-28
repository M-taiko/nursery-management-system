@extends('layouts.app')

@section('title', 'رعاية أبنائي')

@section('content')
    <x-z.page-head title="رعاية أبنائي اليومية" desc="الوجبات والقيلولة كما سجلها المعلمون">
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
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
                </div>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($logs->isEmpty())
                <x-z.empty icon="pi-apple" title="لا سجلات رعاية" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الفطور') }}</th>
                            <th>{{ __('الغداء') }}</th>
                            <th>{{ __('السناك') }}</th>
                            <th class="is-num">{{ __('القيلولة') }}</th>
                            <th class="is-wrap">{{ __('ملاحظات') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $log->care_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell">{{ $log->child?->name }}</div></td>
                                <td><div class="z-cell">{{ $log->breakfast ? label($log->breakfast_rating) : '—' }}</div></td>
                                <td><div class="z-cell">{{ $log->lunch ? label($log->lunch_rating) : '—' }}</div></td>
                                <td><div class="z-cell">{{ $log->snack ? label($log->snack_rating) : '—' }}</div></td>
                                <td class="is-num z-num">
                                    <div class="z-cell">
                                        @if ($log->nap_start)
                                            <span class="z-ltr-text" dir="ltr">{{ $log->nap_start->format('H:i') }} → {{ $log->nap_end?->format('H:i') ?? '—' }}</span>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $log->notes }}</small></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $logs->links() }}
            @endif
        </div>
    </section>
@endsection
