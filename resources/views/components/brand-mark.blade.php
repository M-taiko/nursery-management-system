@props(['size' => 40, 'alt' => null])
<img class="brand-mark" {{ $attributes }} src="{{ asset('images/brand/nursery-mark.svg') }}" width="{{ $size }}" height="{{ $size }}" alt="{{ $alt ?? config('app.name') }}">
