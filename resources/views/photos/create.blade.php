@extends('layouts.app')

@section('title', __('photos.upload_title'))

@section('content')
    @php($chosenClassroom = (string) old('classroom_id', request('classroom_id') ?? $classrooms->first()?->id))
    <div class="app-feed">
        <x-z.page-head :title="__('photos.upload_title')" :desc="__('photos.upload_description')" />

        <form method="GET" hidden data-children-filter><input type="hidden" name="classroom_id"></form>

        <x-z.card>
            <form method="POST" action="{{ route($area . '.photos.store') }}" enctype="multipart/form-data" class="app-stack">
                @csrf

                <x-z.select :label="__('photos.classroom')" name="classroom_id" :options="$classrooms->pluck('name', 'id')->all()" :selected="$chosenClassroom" data-classroom-picker required />

                <fieldset class="app-choices app-choices-people">
                    <legend class="app-field-label">{{ __('photos.child') }}<span class="app-req">*</span></legend>
                    <small class="app-muted app-choices-hint">{{ __('photos.consent_hint') }}</small>
                    @forelse ($children as $child)
                        <label class="app-choice">
                            <input type="radio" name="child_id" value="{{ $child->id }}" required @checked((string) old('child_id', request('child_id')) === (string) $child->id)>
                            <x-person-avatar :name="$child->name" :photo="$child->photo ? $child->photo_url : null" />
                            <span>{{ $child->name }}</span>
                        </label>
                    @empty
                        <p class="app-choices-empty app-muted"><i class="pi pi-users"></i>{{ __('photos.no_children') }}</p>
                    @endforelse
                </fieldset>
                @error('child_id')<p class="z-field-error" role="alert">{{ $message }}</p>@enderror

                <x-photo-drop :label="__('photos.files')" required />

                <div class="app-form-grid">
                    <x-z.field :label="__('photos.activity')" name="activity" maxlength="100" :placeholder="__('photos.activity_placeholder')" />
                    <x-z.field :label="__('photos.date')" name="photo_date" type="date" :value="now()->toDateString()" required />
                    <x-z.textarea class="app-col-span-2" :label="__('photos.note')" name="description" rows="2" />
                </div>

                <div class="app-form-actions">
                    <button type="submit" class="z-btn" @disabled($children->isEmpty())><i class="pi pi-cloud-upload"></i><span>{{ __('photos.upload') }}</span></button>
                    <a class="z-btn z-btn-outlined" href="{{ route($area . '.photos.index') }}"><span>{{ __('photos.cancel') }}</span></a>
                </div>
            </form>
        </x-z.card>
    </div>
@endsection
