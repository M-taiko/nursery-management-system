@props([
    'photo',
    'alt' => null,
    'lazy' => true,
])

@if ($photo->is_video)
    <video class="app-media-video" src="{{ $photo->photo_url }}" controls preload="metadata" playsinline @if ($lazy) loading="lazy" @endif aria-label="{{ $alt ?? $photo->child?->name }}"></video>
@else
    <img src="{{ $photo->photo_url }}" alt="{{ $alt ?? $photo->child?->name }}" width="400" height="300" @if ($lazy) loading="lazy" @endif>
@endif
