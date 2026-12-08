@extends('layouts.app')

@section('title', 'رعاية أبنائي')

@section('content')
    <x-z.page-head title="رعاية أبنائي اليومية" desc="الوجبات والقيلولة كما سجلها المعلمون">
        <x-slot:actions>
            <form method="GET" class="z-toolbar" style="margin:0">
                <select class="z-input z-input-sm" name="child" aria-label="الطفل">
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                    @endforeach
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($logs->isEmpty())
                <x-z.empty icon="pi-apple" title="لا سجلات رعاية" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('الطفل') }}</th>
                                <th>{{ __('الفطور') }}</th>
                                <th>{{ __('الغداء') }}</th>
                                <th>{{ __('السناك') }}</th>
                                <th class="is-num">{{ __('القيلولة') }}</th>
                                <th>{{ __('ملاحظات') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="z-num">{{ $log->care_date->format('Y-m-d') }}</td>
                                    <td>{{ $log->child?->name }}</td>
                                    <td>{{ $log->breakfast ? label($log->breakfast_rating) : '—' }}</td>
                                    <td>{{ $log->lunch ? label($log->lunch_rating) : '—' }}</td>
                                    <td>{{ $log->snack ? label($log->snack_rating) : '—' }}</td>
                                    <td class="is-num z-num">
                                        @if ($log->nap_start)
                                            <span dir="ltr">{{ $log->nap_start->format('H:i') }} → {{ $log->nap_end?->format('H:i') ?? '—' }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td><small class="app-muted">{{ $log->notes }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $logs->links() }}
            @endif
        </div>
    </section>
@endsection
