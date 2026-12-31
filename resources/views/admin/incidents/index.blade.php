@extends('layouts.app')

@section('title', 'الحوادث والملاحظات الصحية')

@section('content')
    <x-z.page-head title="الحوادث والملاحظات الصحية" desc="إصابات وأوعاك وحوادث اليوم السابقة">
        @can('record incidents')
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.incidents.create') }}"><i class="pi pi-plus"></i><span>تسجيل حادث</span></a>
        </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">النوع</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="type" aria-label="النوع">
                                <option value="">{{ __('كل الأنواع') }}</option>
                                <option value="injury" @selected(request('type') === 'injury')>إصابة</option>
                                <option value="illness" @selected(request('type') === 'illness')>وعكة صحية</option>
                                <option value="accident" @selected(request('type') === 'accident')>حادث</option>
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الخطورة</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="severity" aria-label="الخطورة">
                                <option value="">{{ __('كل الدرجات') }}</option>
                                <option value="minor" @selected(request('severity') === 'minor')>بسيطة</option>
                                <option value="moderate" @selected(request('severity') === 'moderate')>متوسطة</option>
                                <option value="severe" @selected(request('severity') === 'severe')>شديدة</option>
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">من</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="from" value="{{ request('from') }}" aria-label="من">
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">إلى</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="to" value="{{ request('to') }}" aria-label="إلى">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $incidents->total() }}</span>
                </div>
            </form>

            @if ($incidents->isEmpty())
                <x-z.empty icon="pi-shield" title="لا حوادث" hint="لم يُسجل أي حادث ضمن هذه التصفية" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('النوع') }}</th>
                            <th>{{ __('الخطورة') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                            <th class="is-wrap">{{ __('الوصف') }}</th>
                            <th class="is-wrap">{{ __('الإجراء المتخذ') }}</th>
                            <th>{{ __('ولي الأمر') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($incidents as $incident)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $incident->child?->initials }}</span>
                                            <div>
                                                <span>{{ $incident->child?->name }}</span>
                                                <small class="app-muted">{{ $incident->child?->classroom?->name }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="z-cell"><span class="z-tag z-tag-primary">{{ label($incident->type) }}</span></div></td>
                                <td>
                                    <div class="z-cell">
                                        @php($severityClass = ['minor' => '', 'moderate' => 'z-tag-warn', 'severe' => 'z-tag-bad'][$incident->severity] ?? '')
                                        <span class="z-tag {{ $severityClass }}">{{ label($incident->severity) }}</span>
                                    </div>
                                </td>
                                <td class="z-num"><div class="z-cell">{{ $incident->incident_date->format('Y-m-d') }}</div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ Str::limit($incident->description, 80) }}</small></div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $incident->action_taken ? Str::limit($incident->action_taken, 60) : '—' }}</small></div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($incident->parent_notified)
                                            <span class="z-tag z-tag-good"><i class="pi pi-bell"></i>تم إشعاره</span>
                                        @else
                                            <span class="app-muted">—</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @can('manage settings')
                                        <x-z.delete :action="route('admin.incidents.destroy', $incident)" :name="'حادث ' . $incident->child?->name" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $incidents->links() }}
            @endif
        </div>
    </section>
@endsection
