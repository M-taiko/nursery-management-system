@extends('layouts.app')

@section('title', 'سلوك أبنائي')

@section('content')
    <x-z.page-head title="سلوك أبنائي" desc="ملاحظات المعلمين عن السلوك داخل الروضة">
        <x-slot:actions>
            <form method="GET" class="z-toolbar" style="margin:0">
                <select class="z-input z-input-sm" name="child" aria-label="الطفل">
                    <option value="">{{ __('كل الأبناء') }}</option>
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
            @if ($records->isEmpty())
                <x-z.empty icon="pi-face-smile" title="لا ملاحظات سلوك" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('الطفل') }}</th>
                                <th>{{ __('النوع') }}</th>
                                <th>{{ __('التصنيف') }}</th>
                                <th>{{ __('الوصف') }}</th>
                                <th>{{ __('الإجراء المتخذ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <td class="z-num">{{ $record->record_date->format('Y-m-d') }}</td>
                                    <td>{{ $record->child?->name }}</td>
                                    <td><x-z.status :value="$record->type" /></td>
                                    <td>{{ $record->category ?? '—' }}</td>
                                    <td><small class="app-muted">{{ Str::limit($record->description, 60) }}</small></td>
                                    <td><small class="app-muted">{{ $record->action_taken ?? '—' }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $records->links() }}
            @endif
        </div>
    </section>
@endsection
