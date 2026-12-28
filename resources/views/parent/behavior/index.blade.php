@extends('layouts.app')

@section('title', 'سلوك أبنائي')

@section('content')
    <x-z.page-head title="سلوك أبنائي" desc="ملاحظات المعلمين عن السلوك داخل الروضة">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الطفل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="child" aria-label="الطفل">
                                <option value="">{{ __('كل الأبناء') }}</option>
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
            @if ($records->isEmpty())
                <x-z.empty icon="pi-face-smile" title="لا ملاحظات سلوك" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('النوع') }}</th>
                            <th>{{ __('التصنيف') }}</th>
                            <th class="is-wrap">{{ __('الوصف') }}</th>
                            <th class="is-wrap">{{ __('الإجراء المتخذ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $record->record_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell">{{ $record->child?->name }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$record->type" /></div></td>
                                <td><div class="z-cell">{{ $record->category ?? '—' }}</div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ Str::limit($record->description, 60) }}</small></div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $record->action_taken ?? '—' }}</small></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $records->links() }}
            @endif
        </div>
    </section>
@endsection
