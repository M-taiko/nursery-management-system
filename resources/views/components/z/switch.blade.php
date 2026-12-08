@props(['label', 'name', 'checked' => false, 'hint' => null])

<label class="app-switch-field">
    <span class="z-switch">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))>
    </span>
    <span class="app-field-label">{{ $label }}</span>
    @if ($hint)<span class="app-field-hint">{{ $hint }}</span>@endif
</label>
