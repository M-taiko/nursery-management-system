@props([
    'label',
    'name',
    'options' => [],
    'selected' => null,
    'required' => false,
    'placeholder' => null,
    'hint' => null,
    'icon' => null,
])

@php
    $old = old($name, $selected);
    $error = isset($errors) ? $errors->has($name) : false;
    // Grid placement (app-col-span-*) belongs to the field's cell, never to the control.
    $span = collect(explode(' ', (string) $attributes->get('class', '')))->filter(fn ($c) => str_starts_with($c, 'app-col-span-'))->implode(' ');
@endphp

<div class="app-field {{ $span }}">
    <label class="app-field-label" for="f-{{ $name }}">{{ $label }}@if ($required)<span class="app-req">*</span>@endif</label>
    @if ($icon)
        <div class="z-field"><i class="pi {{ $icon }}"></i>
    @endif
    <select
        id="f-{{ $name }}"
        name="{{ $name }}"
        @required($required)
        {{ $attributes->class(['z-input' => true, 'z-input-fluid' => true, 'is-invalid' => $error]) }}
        aria-invalid="{{ $error ? 'true' : 'false' }}"
    >
        @if ($placeholder)
            <option value="" @if ($old === null || $old === '') selected @endif>{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($old !== null && (string) $old === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        @isset($optionsSlot)
            {{ $optionsSlot }}
        @endisset
    </select>
    @if ($icon)</div>@endif
    @if ($error && isset($errors))
        <p class="z-field-error" role="alert"><i class="pi pi-exclamation-circle" aria-hidden="true"></i>{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p class="z-field-hint">{{ $hint }}</p>
    @endif
</div>
