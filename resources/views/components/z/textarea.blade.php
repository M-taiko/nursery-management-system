@props([
    'label',
    'name',
    'value' => null,
    'rows' => 3,
    'required' => false,
    'placeholder' => null,
    'hint' => null,
])

@php
    $old = old($name);
    $error = isset($errors) ? $errors->has($name) : false;
    // Grid placement (app-col-span-*) belongs to the field's cell, never to the control.
    $span = collect(explode(' ', (string) $attributes->get('class', '')))->filter(fn ($c) => str_starts_with($c, 'app-col-span-'))->implode(' ');
@endphp

<div class="app-field {{ $span }}">
    <label class="app-field-label" for="f-{{ $name }}">{{ $label }}@if ($required)<span class="app-req">*</span>@endif</label>
    <textarea
        id="f-{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @required($required)
        {{ $attributes->class(['z-input' => true, 'z-input-fluid' => true, 'is-invalid' => $error]) }}
        aria-invalid="{{ $error ? 'true' : 'false' }}"
    >{{ $old ?? $value }}</textarea>
    @if ($error && isset($errors))
        <p class="z-field-error" role="alert"><i class="pi pi-exclamation-circle" aria-hidden="true"></i>{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p class="z-field-hint">{{ $hint }}</p>
    @endif
</div>
