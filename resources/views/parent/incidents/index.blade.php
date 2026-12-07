@extends('layouts.app')

@section('title', 'حوادث أبنائي')

@section('content')
    <x-z.page-head title="حوادث وملاحظات أبنائي" desc="ما سجلته الروضة من إصابات وأوعاك وما اتخذته">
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
            @if ($incidents->isEmpty())
                <x-z.empty icon="pi-shield" title="لا حوادث" hint="لم يُسجل أي حادث — الحمد لله" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('الطفل') }}</th>
                                <th>{{ __('النوع') }}</th>
                                <th>{{ __('الخطورة') }}</th>
                                <th>{{ __('الوصف') }}</th>
                                <th>{{ __('الإجراء المتخذ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($incidents as $incident)
                                <tr>
                                    <td class="z-num">{{ $incident->incident_date->format('Y-m-d') }}</td>
                                    <td>{{ $incident->child?->name }}</td>
                                    <td><span class="z-tag z-tag-info">{{ label($incident->type) }}</span></td>
                                    <td><x-z.status :value="$incident->severity" /></td>
                                    <td><small class="app-muted">{{ Str::limit($incident->description, 60) }}</small></td>
                                    <td><small class="app-muted">{{ $incident->action_taken ?? '—' }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $incidents->links() }}
            @endif
        </div>
    </section>
@endsection
