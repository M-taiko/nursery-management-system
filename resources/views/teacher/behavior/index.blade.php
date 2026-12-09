@extends('layouts.app')

@section('title', 'سجل السلوك')

@section('content')
    <x-z.page-head title="سجل السلوك" desc="ملاحظاتي عن سلوك الأطفال">
        @can('record behavior')
        <x-slot:actions>
            <a class="z-btn" href="{{ route('teacher.behavior.create') }}"><i class="pi pi-plus"></i><span>ملاحظة جديدة</span></a>
        </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-toolbar">
                <select class="z-input z-input-sm" name="type" aria-label="النوع">
                    <option value="">{{ __('كل الأنواع') }}</option>
                    <option value="positive" @selected(request('type') === 'positive')>إيجابي</option>
                    <option value="neutral" @selected(request('type') === 'neutral')>محايد</option>
                    <option value="negative" @selected(request('type') === 'negative')>سلبي</option>
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $records->total() }}</span>
            </form>

            @if ($records->isEmpty())
                <x-z.empty icon="pi-face-smile" title="لا ملاحظات" hint="سجل أول ملاحظة سلوك" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الطفل') }}</th>
                                <th>{{ __('النوع') }}</th>
                                <th>{{ __('التصنيف') }}</th>
                                <th>{{ __('الوصف') }}</th>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('ولي الأمر') }}</th>
                                <th class="is-actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <td>{{ $record->child?->name }}</td>
                                    <td><x-z.status :value="$record->type" /></td>
                                    <td>{{ $record->category ?? '—' }}</td>
                                    <td><small class="app-muted">{{ Str::limit($record->description, 60) }}</small></td>
                                    <td class="z-num">{{ $record->record_date->format('Y-m-d') }}</td>
                                    <td>
                                        @if ($record->parent_notified)
                                            <span class="z-tag z-tag-good"><i class="pi pi-bell"></i>تم إشعاره</span>
                                        @else
                                            <small class="app-muted">—</small>
                                        @endif
                                    </td>
                                    <td class="is-actions">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('teacher.behavior.edit', $record) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                    </td>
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
