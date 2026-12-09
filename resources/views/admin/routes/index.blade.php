@extends('layouts.app')

@section('title', 'خطوط المواصلات')

@section('content')
    <x-z.page-head title="خطوط المواصلات" desc="المركبات والسائقون والمحطات والركاب">
        @can('manage transport')
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.routes.create') }}"><i class="pi pi-plus"></i><span>خط جديد</span></a>
        </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-toolbar">
                <div class="z-field">
                    <i class="pi pi-search"></i>
                    <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم الخط أو رقم المركبة…">
                </div>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $routes->total() }}</span>
            </form>

            @if ($routes->isEmpty())
                <x-z.empty icon="pi-truck" title="لا خطوط" hint="أنشئ أول خط مواصلات" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الخط') }}</th>
                                <th>{{ __('المركبة') }}</th>
                                <th>{{ __('السائق') }}</th>
                                <th>{{ __('المشرف') }}</th>
                                <th class="is-num">{{ __('المحطات') }}</th>
                                <th class="is-num">{{ __('الركاب') }}</th>
                                <th>{{ __('الحالة') }}</th>
                                <th class="is-actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($routes as $route)
                                <tr>
                                    <td><a class="z-link" href="{{ route('admin.routes.show', $route) }}">{{ $route->name }}</a></td>
                                    <td class="z-num">{{ $route->vehicle_plate }} <small class="app-muted">({{ $route->capacity }} مقعد)</small></td>
                                    <td>
                                        {{ $route->driver?->name ?? '—' }}
                                        @if ($route->driver_phone)
                                            <small class="app-muted z-num">{{ $route->driver_phone }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $route->supervisor?->name ?? '—' }}</td>
                                    <td class="is-num z-num">{{ $route->stops->count() }}</td>
                                    <td class="is-num z-num">{{ $route->riders_count }}</td>
                                    <td>
                                        @if ($route->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-minus-circle"></i>موقوف</span>
                                        @endif
                                    </td>
                                    <td class="is-actions">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.routes.show', $route) }}" data-zad-tooltip="{{ __('المحطات') }}"><i class="pi pi-map-marker"></i></a>
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.routes.edit', $route) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                        <x-z.delete :action="route('admin.routes.destroy', $route)" :name="'خط ' . $route->name" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $routes->links() }}
            @endif
        </div>
    </section>
@endsection
