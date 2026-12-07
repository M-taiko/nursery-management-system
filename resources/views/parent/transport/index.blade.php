@extends('layouts.app')

@section('title', 'مواصلات أبنائي')

@section('content')
    <x-z.page-head title="مواصلات أبنائي" desc="خطوط الباص والمحطة والسائق" />

    <section class="z-section">
        @if ($assignments->isEmpty())
            <x-z.empty icon="pi-truck" title="لا اشتراك مواصلات" hint="لم يُسجل أي من أبنائك في خدمة الباص" />
        @else
            <div class="app-cards-grid">
                @foreach ($assignments as $assignment)
                    @php($route = $assignment->busRoute)
                    <x-z.card>
                        <div class="app-child-card-head">
                            <span class="app-avatar-sm">{{ $assignment->child?->initials }}</span>
                            <div>
                                <span>{{ $assignment->child?->name }}</span>
                                <small class="app-muted">{{ label($assignment->direction) }}</small>
                            </div>
                        </div>
                        <div class="app-kv"><span>{{ __('الخط') }}</span><span>{{ $route?->name }}</span></div>
                        <div class="app-kv"><span>{{ __('المحطة') }}</span><span>{{ $assignment->stop?->name ?? '—' }}</span></div>
                        <div class="app-kv"><span>{{ __('السائق') }}</span><span>{{ $route?->driver?->name ?? '—' }}</span></div>
                        @if ($route?->driver_phone)
                            <div class="app-kv"><span>{{ __('هاتف السائق') }}</span><span class="z-num">{{ $route->driver_phone }}</span></div>
                        @endif
                        @if ($assignment->stop?->morning_time)
                            <div class="app-kv"><span>{{ __('موعد الصباح') }}</span><span class="z-num">{{ $assignment->stop->morning_time->format('H:i') }}</span></div>
                        @endif
                        @if ($assignment->stop?->evening_time)
                            <div class="app-kv"><span>{{ __('موعد المساء') }}</span><span class="z-num">{{ $assignment->stop->evening_time->format('H:i') }}</span></div>
                        @endif
                    </x-z.card>
                @endforeach
            </div>
        @endif
    </section>
@endsection
