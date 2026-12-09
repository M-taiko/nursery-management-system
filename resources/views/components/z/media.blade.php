@props([
    'photo',
    'alt' => null,
    'lazy' => true,
])

<img src="{{ $photo->photo_url }}" alt="{{ $alt ?? $photo->child?->name }}" width="400" height="300" @if ($lazy) loading="lazy" @endif>
