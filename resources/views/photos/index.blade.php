@extends('layouts.app')

@section('title', __('photos.title'))

@section('content')
    <x-z.page-head :title="__('photos.title')" :desc="__('photos.description')">
        <x-slot:actions>
            <a class="z-btn" href="{{ route($area . '.photos.create') }}"><i class="pi pi-camera"></i><span>{{ __('photos.upload') }}</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap app-toolbar-only">
            <x-z.toolbar-search :placeholder="__('photos.search')">
                <label class="z-list-toolbar-field">
                    <span class="z-list-toolbar-label">{{ __('photos.classroom') }}</span>
                    <select class="z-input z-input-sm z-list-toolbar-control" name="classroom_id">
                        <option value="">{{ __('photos.all_classrooms') }}</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected((string) $classroom->id === request('classroom_id'))>{{ $classroom->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="z-list-toolbar-field">
                    <span class="z-list-toolbar-label">{{ __('photos.day') }}</span>
                    <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="date" value="{{ request('date') }}">
                </label>
                <x-slot:actions>
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>{{ __('photos.filter') }}</span></button>
                    <span class="z-badge">{{ $photos->total() }}</span>
                </x-slot:actions>
            </x-z.toolbar-search>
        </div>

        @forelse ($photos->groupBy(fn ($photo) => $photo->photo_date->toDateString()) as $dayPhotos)
            @include('photos._day', ['deletable' => true])
        @empty
            <x-z.empty class="app-panel" icon="pi-images" :title="request()->hasAny(['search', 'classroom_id', 'date']) ? null : __('photos.empty')" :hint="request()->hasAny(['search', 'classroom_id', 'date']) ? null : __('photos.empty_hint')" />
        @endforelse
        {{ $photos->links() }}
    </section>
    <x-photo-viewer />
@endsection
