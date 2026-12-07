@props([
    'label',
    'name',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'placeholder' => null,
    'hint' => null,
    'icon' => null,
    'disabled' => false,
    'autocomplete' => null,
])

@php
    $old = old($name);
    $error = isset($errors) ? $errors->has($name) : false;
@endphp

<div class="app-field">
    <label class="app-field-label" for="f-{{ $name }}">{{ $label }}@if ($required)<span class="app-req">*</span>@endif</label>
    @if ($icon)
        <div class="z-field"><i class="pi {{ $icon }}"></i>
    @endif
    <input
        id="f-{{ $name }}"
        type="{{ $type }}"
        name="{{ $name }}"
        value="{{ $old ?? $value }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @required($required)
        @disabled($disabled)
        {{ $attributes->class(['z-input' => true, 'z-input-fluid' => true, 'is-invalid' => $error]) }}
    >
    @if ($icon)</div>@endif
    @if ($error && isset($errors))
        <p class="app-field-error"><i class="pi pi-times-circle"></i>{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p class="app-field-hint">{{ $hint }}</p>
    @endif
</div>
