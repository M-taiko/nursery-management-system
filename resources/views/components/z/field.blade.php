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
    // Off for a field the server alone judges: the browser's own message would stop the form before it is sent, and the field would never turn red.
    'native' => true,
    'error' => null,
])

@php
    $old = old($name);
    // An error passed in as "" (what `$errors->first()` gives when there is none) is no error.
    $message = $error !== null && $error !== '' ? $error : (isset($errors) && $errors->has($name) ? $errors->first($name) : null);
    // Grid placement (app-col-span-*) belongs to the field's cell, never to the input.
    $span = collect(explode(' ', (string) $attributes->get('class', '')))->filter(fn ($c) => str_starts_with($c, 'app-col-span-'))->implode(' ');
@endphp

<div class="app-field {{ $span }}">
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
        @required($required && $native)
        @disabled($disabled)
        {{ $attributes->only(['min', 'max', 'step', 'maxlength', 'inputmode', 'pattern', 'list', 'data-*']) }}
        {{ $attributes->class(['z-input' => true, 'z-input-fluid' => true, 'is-invalid' => $message !== null]) }}
        aria-invalid="{{ $message !== null ? 'true' : 'false' }}"
    >
    @if ($icon)</div>@endif
    @if ($message)
        <p class="z-field-error" role="alert"><i class="pi pi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</p>
    @elseif ($hint)
        <p class="z-field-hint">{{ $hint }}</p>
    @endif
</div>
