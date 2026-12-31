@props(['name', 'photo' => null])

<span {{ $attributes->class(['app-face']) }} aria-hidden="true">
    @if ($photo)
        <img src="{{ $photo }}" alt="" loading="lazy">
    @else
        {{ mb_strtoupper(mb_substr(trim((string) $name), 0, 1)) }}
    @endif
</span>
