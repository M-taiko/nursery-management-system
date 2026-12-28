@extends('layouts.app')

@section('title', 'حوادث أبنائي')

@section('content')
    <x-z.page-head title="حوادث وملاحظات أبنائي" desc="ما سجلته الروضة من إصابات وأوعاك وما اتخذته">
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
            @if ($incidents->isEmpty())
                <x-z.empty icon="pi-shield" title="لا حوادث" hint="لم يُسجل أي حادث — الحمد لله" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('النوع') }}</th>
                            <th>{{ __('الخطورة') }}</th>
                            <th class="is-wrap">{{ __('الوصف') }}</th>
                            <th class="is-wrap">{{ __('الإجراء المتخذ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($incidents as $incident)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $incident->incident_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell">{{ $incident->child?->name }}</div></td>
                                <td><div class="z-cell"><span class="z-tag z-tag-info">{{ label($incident->type) }}</span></div></td>
                                <td><div class="z-cell"><x-z.status :value="$incident->severity" /></div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ Str::limit($incident->description, 60) }}</small></div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $incident->action_taken ?? '—' }}</small></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $incidents->links() }}
            @endif
        </div>
    </section>
@endsection
