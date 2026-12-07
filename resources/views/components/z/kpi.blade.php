@props([
    'label',
    'value',
    'tone' => 'neutral',
    'icon' => 'pi-chart-line',
    'unit' => null,
    'exact' => null,
    'foot' => null,
    'spark' => null,
    'sparkColor' => null,
])

<article {{ $attributes->class(['z-kpi', 'tone-' . $tone]) }}>
    <div class="z-kpi-glow"></div>
    <div class="z-kpi-title">
        <span class="z-kpi-chip"><i class="pi {{ $icon }}"></i></span>
        <span class="z-kpi-label">{{ $label }}</span>
    </div>
    <div class="z-kpi-value">
        <span @if ($spark === null) data-zad-count="{{ is_numeric($value) ? $value : 0 }}" @endif>{{ $value }}</span>
        @if ($unit)<span class="z-kpi-unit">{{ $unit }}</span>@endif
    </div>
    @if ($exact)<div class="z-kpi-exact z-num">{{ $exact }}</div>@endif
    @if ($spark)
        <div class="z-kpi-spark" data-zad-spark="{{ $spark }}" @if ($sparkColor) data-zad-color="{{ $sparkColor }}" @endif></div>
    @endif
    @if ($foot)<div class="z-kpi-foot">{{ $foot }}</div>@endif
</article>
