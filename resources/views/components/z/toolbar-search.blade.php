@props(['placeholder' => 'بحث…', 'name' => 'search', 'value' => null, 'action' => null])

{{-- The list's toolbar: the search opens the first line, the slot's filters (each a caption over its
     control, `.z-list-toolbar-field`) take the second, and the actions close the first. --}}
<form method="GET" {{ $attributes->class(['z-list-toolbar']) }} @if ($action) action="{{ $action }}" @endif>
    <div class="z-list-toolbar-search">
        <div class="z-field">
            <i class="pi pi-search"></i>
            <input class="z-input z-input-sm z-list-toolbar-control" type="text" name="{{ $name }}" value="{{ $value ?? request($name) }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
        </div>
    </div>
    <div class="z-list-toolbar-filters">{{ $slot }}</div>
    @isset($actions)
        <div class="z-list-toolbar-end">{{ $actions }}</div>
    @endisset
</form>
