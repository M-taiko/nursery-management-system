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

    {{-- The real input stays in the tab order; the label is what the user sees and clicks. --}}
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
        <label class="z-btn z-btn-outlined app-file-button" for="{{ $id }}"><i class="pi pi-upload"></i><span>اختر ملفاً</span></label>
        <span class="app-file-name app-muted" data-file-name aria-live="polite">{{ $multiple ? 'لم تُختر ملفات' : 'لم يُختر ملف' }}</span>
    </div>

    @if ($error)
        <p class="z-field-error" role="alert"><i class="pi pi-exclamation-circle" aria-hidden="true"></i>{{ $error }}</p>
    @elseif ($hint)
        <p class="z-field-hint">{{ $hint }}</p>
    @endif
</div>
