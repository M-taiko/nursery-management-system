@extends('layouts.app')

@section('title', 'لوحة الرحلات')

@php($dialogId = 'trip-dlg')

@section('content')
    <x-z.page-head title="لوحة الرحلات" desc="متابعة استلام وتسليم أطفال الباص خلال اليوم">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">التاريخ</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="date" value="{{ $date }}" aria-label="التاريخ">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-calendar"></i><span>عرض</span></button>
                </div>
            </form>
            @can('record trips')
                <button type="button" class="z-btn" data-zad-dialog-open="{{ $dialogId }}"><i class="pi pi-plus"></i><span>رحلة جديدة</span></button>
            @endcan
        </x-slot:actions>
    </x-z.page-head>

    @if ($trips->isEmpty())
        <section class="z-section">
            <x-z.empty icon="pi-truck" title="لا رحلات في {{ $date }}" hint="أنشئ رحلة صباحية ومسائية لكل خط" />
        </section>
    @else
        @foreach ($trips as $trip)
            <section class="z-section">
                <div class="z-section-head">
                    <div>
                        <h2>{{ $trip->busRoute->name }} · <span class="z-tag z-tag-info">{{ label($trip->direction) }}</span></h2>
                        <p class="z-section-hint">
                            {{ $trip->busRoute->vehicle_plate }} · السائق: {{ $trip->busRoute->driver?->name ?? '—' }} · المشرف: {{ $trip->supervisor?->name ?? '—' }}
                        </p>
                    </div>
                    <div class="z-card-actions">
                        <x-z.status :value="$trip->status" />
                        <span class="z-badge">{{ $trip->passengers->count() }} طفلاً</span>
                    </div>
                </div>

                <div class="z-table-wrap">
                                        <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الطفل') }}</th>
                                <th>{{ __('المحطة') }}</th>
                                <th>{{ __('الحالة') }}</th>
                                <th class="is-num">{{ __('الوقت') }}</th>
                                <th class="is-actions">{{ __('إجراء') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($trip->passengers as $passenger)
                                <tr>
                                    <td>
                                        <div class="z-cell">
                                            <div class="app-person-cell">
                                                <span class="app-avatar-sm">{{ $passenger->child?->initials }}</span>
                                                <div>
                                                    <span>{{ $passenger->child?->name }}</span>
                                                    <small class="app-muted">{{ $passenger->child?->classroom?->name }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><div class="z-cell">{{ $passenger->stop?->name ?? '—' }}</div></td>
                                    <td><div class="z-cell"><x-z.status :value="$passenger->status" /></div></td>
                                    <td class="is-num z-num">
                                        <div class="z-cell">
                                            {{ ($passenger->picked_at ?? $passenger->dropped_at)?->format('H:i') ?? '—' }}
                                        </div>
                                    </td>
                                    <td class="is-actions">
                                        <div class="z-cell">
                                            @can('record trips')
                                                @if ($passenger->status === 'waiting')
                                                    <form method="POST" action="{{ route('admin.trips.passengers.mark', $passenger) }}" class="app-inline-form">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="action" value="picked">
                                                        <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-truck"></i><span>استقل</span></button>
                                                    </form>
                                                @elseif ($passenger->status === 'picked')
                                                    <form method="POST" action="{{ route('admin.trips.passengers.mark', $passenger) }}" class="app-inline-form">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="action" value="dropped">
                                                        <button class="z-btn z-btn-sm z-btn-outlined" type="submit"><i class="pi pi-home"></i><span>نزل</span></button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    @endif

    @can('record trips')
        <div class="z-dialog-mask" id="{{ $dialogId }}">
            <div class="z-dialog" role="dialog" aria-modal="true">
                <div class="z-dialog-head">
                    <span class="z-dialog-title">إنشاء رحلة</span>
                    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                </div>
                <form method="POST" action="{{ route('admin.trips.store') }}">
                    @csrf
                    <div class="z-dialog-body app-form-grid">
                        <x-z.select label="الخط" name="bus_route_id" :options="$routes->mapWithKeys(fn ($r) => [$r->id => $r->name])->all()" :selected="old('bus_route_id')" required />
                        <x-z.select label="الاتجاه" name="direction" :options="['morning' => 'صباحية (استلام)', 'evening' => 'مسائية (تسليم)']" :selected="old('direction', 'morning')" required />
                        <x-z.field label="التاريخ" name="trip_date" type="date" :value="old('trip_date', $date)" required />
                        <x-z.select label="مشرف الرحلة (اختياري)" name="supervisor_id" :options="$staff->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="old('supervisor_id')" placeholder="مشرف الخط" />
                        <div class="app-col-span-2">
                            <x-z.textarea label="ملاحظات" name="notes" :value="old('notes')" />
                        </div>
                    </div>
                    <div class="z-dialog-foot">
                        <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>{{ __('إلغاء') }}</span></button>
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إنشاء الرحلة</span></button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection
