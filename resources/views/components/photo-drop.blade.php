@props(['label', 'name' => 'photos', 'required' => false])

@php
    $messages = collect($errors->get($name))->merge(collect($errors->get($name . '.*'))->flatten())->unique();
@endphp

<div class="app-field" data-drop>
    <span class="app-field-label" id="drop-{{ $name }}">{{ $label }}@if ($required)<span class="app-req">*</span>@endif</span>
    <div @class(['app-drop', 'is-invalid' => $messages->isNotEmpty()])>
        <input type="file" name="{{ $name }}[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple @required($required) aria-labelledby="drop-{{ $name }}" data-drop-input>
        <span class="app-drop-icon"><i class="pi pi-images"></i></span>
        <b>{{ __('photos.drop') }}</b>
        <small class="app-muted">{{ __('photos.limits') }}</small>
    </div>
    <div class="app-drop-previews" data-drop-previews></div>
    @foreach ($messages as $message)
        <p class="z-field-error" role="alert"><i class="pi pi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</p>
    @endforeach
</div>
