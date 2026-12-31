@props(['label', 'name', 'checked' => false, 'hint' => null])

<label class="app-switch-field">
    <span class="z-switch">
        {{-- An unticked box submits nothing, and "off" would never be saved. --}}
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))>
    </span>
    <span class="app-field-label">{{ $label }}</span>
    @if ($hint)<span class="z-field-hint">{{ $hint }}</span>@endif
</label>
