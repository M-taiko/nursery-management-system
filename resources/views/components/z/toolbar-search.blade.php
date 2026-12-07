@props(['placeholder' => 'بحث…', 'name' => 'search', 'value' => null, 'action' => null])

<form method="GET" {{ $attributes->class(['z-toolbar']) }} @if ($action) action="{{ $action }}" @endif>
    <div class="z-field">
        <i class="pi pi-search"></i>
        <input class="z-input z-input-sm" type="text" name="{{ $name }}" value="{{ $value ?? request($name) }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
    </div>
    {{ $slot }}
    @isset($actions){{ $actions }}@endisset
</form>
