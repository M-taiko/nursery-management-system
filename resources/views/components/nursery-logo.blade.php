@props(['nursery' => null, 'size' => 40, 'alt' => null])

{{-- A nursery without an uploaded logo falls back to the platform mark, never another nursery's art. --}}
@if ($nursery?->logo_url)
    <img {{ $attributes }} src="{{ $nursery->logo_url }}" width="{{ $size }}" height="{{ $size }}" alt="{{ $alt ?? $nursery->name }}">
@else
    <x-brand-mark {{ $attributes }} :size="$size" :alt="$alt" />
@endif
