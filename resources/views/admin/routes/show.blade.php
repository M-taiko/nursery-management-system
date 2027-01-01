@extends('layouts.app')

@section('title', 'خط ' . $route->name)

@section('content')
    <x-z.page-head title="خط {{ $route->name }}" desc="{{ $route->vehicle_plate }} · سعة {{ $route->capacity }} مقعد">
        <x-slot:actions>
            @can('manage transport')
            <a class="z-btn z-btn-outlined" href="{{ route('admin.routes.edit', $route) }}"><i class="pi pi-pen-to-square"></i><span>تعديل الخط</span></a>
            @endcan
            <a class="z-btn z-btn-outlined" href="{{ route('admin.trips.index') }}"><i class="pi pi-calendar"></i><span>رحلات اليوم</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div><h2>{{ __('طاقم الخط') }}</h2><p class="z-section-hint">{{ __('السائق والمشرف المسؤولان عن الأطفال أثناء الرحلة') }}</p></div>
        <div class="z-kpi-grid">
            <x-z.kpi label="السائق" :value="$route->driver?->name ?? 'غير مسند'" tone="blue" icon="pi-user" :foot="$route->driver_phone" />
            <x-z.kpi label="مشرف الرحلة" :value="$route->supervisor?->name ?? 'غير مسند'" tone="violet" icon="pi-users" :foot="$route->supervisor_phone" />
            <x-z.kpi label="الركاب النشطون" :value="$route->assignments->count()" tone="emerald" icon="pi-users" :foot="($route->assignments->count() <= $route->capacity ? 'ضمن السعة' : 'تجاوز السعة!')" />
            <x-z.kpi label="المحطات" :value="$route->stops->count()" tone="teal" icon="pi-map-marker" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-section-head">
            <div><h2>{{ __('المحطات') }}</h2><p class="z-section-hint">{{ __('مرتبة حسب تسلسل الرحلة') }}</p></div>
        </div>
        <div class="z-grid-main">
            <div class="z-table-wrap">
                @if ($route->stops->isEmpty())
                    <x-z.empty icon="pi-map-marker" title="لا محطات" hint="أضف أول محطة من النموذج المجاور" />
                @else
                                        <table class="z-table">
                        <thead>
                            <tr>
                                <th class="is-num">#</th>
                                <th>{{ __('المحطة') }}</th>
                                <th>{{ __('المنطقة') }}</th>
                                <th>{{ __('وقت الصباح') }}</th>
                                <th>{{ __('وقت المساء') }}</th>
                                <th class="is-num">{{ __('ركاب المحطة') }}</th>
                                <th class="is-actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($route->stops as $stop)
                                <tr>
                                    <td class="is-num z-num"><div class="z-cell">{{ $stop->stop_order }}</div></td>
                                    <td><div class="z-cell">{{ $stop->name }}</div></td>
                                    <td><div class="z-cell">{{ $stop->area ?? '—' }}</div></td>
                                    <td class="z-num"><div class="z-cell">{{ $stop->morning_time?->format('H:i') ?? '—' }}</div></td>
                                    <td class="z-num"><div class="z-cell">{{ $stop->evening_time?->format('H:i') ?? '—' }}</div></td>
                                    <td class="is-num z-num"><div class="z-cell">{{ $stop->assignments_count }}</div></td>
                                    <td class="is-actions">
                                        <div class="z-cell">
                                            @can('manage transport')
                                            <x-z.delete :action="route('admin.routes.stops.destroy', $stop)" :name="'محطة ' . $stop->name" />
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @can('manage transport')
            <x-z.card title="إضافة محطة" hint="الترتيب يُحسب تلقائياً إن تُرك فارغاً">
                <form method="POST" action="{{ route('admin.routes.stops.store', $route) }}" class="app-form-grid">
                    @csrf
                    <x-z.field label="اسم المحطة" name="name" :value="old('name')" required />
                    <x-z.field label="المنطقة" name="area" :value="old('area')" />
                    <x-z.field label="وقت الصباح" name="morning_time" type="time" :value="old('morning_time')" />
                    <x-z.field label="وقت المساء" name="evening_time" type="time" :value="old('evening_time')" />
                    <x-z.field label="الترتيب (اختياري)" name="stop_order" type="number" min="1" :value="old('stop_order')" />
                    <div class="app-form-actions app-col-span-2">
                        <button type="submit" class="z-btn"><i class="pi pi-plus"></i><span>إضافة المحطة</span></button>
                    </div>
                </form>
            </x-z.card>
            @endcan
        </div>
    </section>

    <section class="z-section">
        <div><h2>{{ __('ركاب الخط') }}</h2><p class="z-section-hint">{{ __('تُدار إسنادات الأطفال من ملف كل طفل') }}</p></div>
        <div class="z-table-wrap">
            @if ($route->assignments->isEmpty())
                <x-z.empty icon="pi-users" title="لا ركاب" hint="اسند الأطفال للخط من صفحة الطفل" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الفصل') }}</th>
                            <th>{{ __('المحطة') }}</th>
                            <th>{{ __('الاتجاه') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($route->assignments as $assignment)
                            <tr>
                                <td><div class="z-cell">@if ($assignment->child)<a class="z-link" href="{{ route('admin.children.show', $assignment->child) }}">{{ $assignment->child->name }}</a>@else — @endif</div></td>
                                <td><div class="z-cell">{{ $assignment->child?->classroom?->name ?? '—' }}</div></td>
                                <td><div class="z-cell">{{ $assignment->stop?->name ?? '—' }}</div></td>
                                <td><div class="z-cell"><span class="z-tag z-tag-info">{{ label($assignment->direction) }}</span></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
