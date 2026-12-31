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
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-search">
                    <div class="z-field">
                        <i class="pi pi-search"></i>
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم الخط أو رقم المركبة…">
                    </div>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $routes->total() }}</span>
                </div>
            </form>

            @if ($routes->isEmpty())
                <x-z.empty icon="pi-truck" title="لا خطوط" hint="أنشئ أول خط مواصلات" />
            @else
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
                                <td><div class="z-cell"><a class="z-link" href="{{ route('admin.routes.show', $route) }}">{{ $route->name }}</a></div></td>
                                <td class="z-num"><div class="z-cell">{{ $route->vehicle_plate }} <small class="app-muted">({{ $route->capacity }} مقعد)</small></div></td>
                                <td>
                                    <div class="z-cell">
                                        {{ $route->driver?->name ?? '—' }}
                                        @if ($route->driver_phone)
                                            <small class="app-muted z-num">{{ $route->driver_phone }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td><div class="z-cell">{{ $route->supervisor?->name ?? '—' }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $route->stops->count() }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $route->riders_count }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($route->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-minus-circle"></i>موقوف</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.routes.show', $route) }}" data-zad-tooltip="{{ __('المحطات') }}"><i class="pi pi-map-marker"></i></a>
                                        @can('manage transport')
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.routes.edit', $route) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                        <x-z.delete :action="route('admin.routes.destroy', $route)" :name="'خط ' . $route->name" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $routes->links() }}
            @endif
        </div>
    </section>
@endsection
