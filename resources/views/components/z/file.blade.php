@props([
    'label',
    'name',
    'hint' => null,
    'accept' => null,
    'multiple' => false,
    'required' => false,
])

@php
    $error = isset($errors) ? $errors->first($name) : null;
    $id = 'f-' . $name . '-' . uniqid();
@endphp

<div class="app-field">
    <span class="app-field-label" id="{{ $id }}-label">{{ $label }}@if ($required)<span class="app-req">*</span>@endif</span>

    {{-- The real input stays in the tab order; the button is what the user sees. --}}
    <div class="app-file">
        <input
            class="app-file-input"
            id="{{ $id }}"
            type="file"
            name="{{ $name }}{{ $multiple ? '[]' : '' }}"
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($multiple) multiple @endif
            @required($required)
            aria-labelledby="{{ $id }}-label"
            data-file-input
        >
        <span class="z-btn z-btn-outlined app-file-button" aria-hidden="true"><i class="pi pi-upload"></i><span>اختر ملفاً</span></span>
        <span class="app-file-name app-muted" data-file-name aria-live="polite">{{ $multiple ? 'لم تُختر ملفات' : 'لم يُختر ملف' }}</span>
    </div>

    @if ($error)
        <p class="app-field-error"><i class="pi pi-times-circle"></i>{{ $error }}</p>
    @elseif ($hint)
        <p class="app-field-hint">{{ $hint }}</p>
    @endif
</div>
