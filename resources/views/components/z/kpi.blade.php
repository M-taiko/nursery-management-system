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

@php
    // The counter animates a plain number while the label shows the formatted
    // value: "178.4K" must count to 178400, not to 178.4.
    $count = null;
    $format = 'int';

    if (is_string($value) && preg_match('/^(-?[\d.,]+)\s*([KM])$/i', trim($value), $m)) {
        $count = (float) str_replace(',', '', $m[1]) * (strtoupper($m[2]) === 'M' ? 1000000 : 1000);
        $format = 'compact';
    } elseif (is_numeric($plain = is_string($value) ? str_replace(',', '', $value) : $value)) {
        $count = (float) $plain;
        $format = $unit ? 'money' : 'int';
    }
@endphp

<article {{ $attributes->class(['z-kpi', 'tone-' . $tone]) }}>
    <div class="z-kpi-glow"></div>
    <div class="z-kpi-title">
        <span class="z-kpi-chip"><i class="pi {{ $icon }}"></i></span>
        <span class="z-kpi-label">{{ $label }}</span>
    </div>
    <div class="z-kpi-value">
        {{-- A negative amount must read "-224.6K", not "224.6K-" in the RTL flow. --}}
        <span
            @if ($count !== null) data-zad-count="{{ $count }}" data-zad-format="{{ $format }}" @endif
            @if ($count !== null && $count < 0) dir="ltr" @endif
        >{{ $value }}</span>
        @if ($unit)<span class="z-kpi-unit">{{ $unit }}</span>@endif
    </div>
    @if ($exact)<div class="z-kpi-exact z-num" @if ($count !== null && $count < 0) dir="ltr" @endif>{{ $exact }}</div>@endif
    @if ($spark)
        <div class="z-kpi-spark" data-zad-spark="{{ $spark }}" @if ($sparkColor) data-zad-color="{{ $sparkColor }}" @endif></div>
    @endif
    @if ($foot)<div class="z-kpi-foot">{{ $foot }}</div>@endif
</article>
