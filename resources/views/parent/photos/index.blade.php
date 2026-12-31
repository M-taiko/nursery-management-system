@extends('layouts.app')

@section('title', __('children.my_photos'))

@section('content')
    <x-z.page-head :title="__('children.my_photos')" :desc="__('children.my_photos_description')" />

    <section class="z-section">
        @if ($siblings->count() > 1)
            <nav class="app-filter" aria-label="{{ __('children.child') }}">
                <a @class(['app-filter-item', 'is-current' => ! request('child')]) href="{{ route('parent.photos.index') }}"><i class="pi pi-users"></i><span>{{ __('children.all_children') }}</span></a>
                @foreach ($siblings as $child)
                    <a @class(['app-filter-item', 'is-current' => request('child') === (string) $child->id]) href="{{ route('parent.photos.index', ['child' => $child->id]) }}"><span>{{ $child->name }}</span></a>
                @endforeach
            </nav>
        @endif

        @forelse ($photos->groupBy(fn ($photo) => $photo->photo_date->toDateString()) as $dayPhotos)
            @include('photos._day')
        @empty
            <x-z.empty class="app-panel" icon="pi-images" :title="__('children.no_photos')" :hint="__('children.no_photos_hint')" />
        @endforelse
        {{ $photos->links() }}
    </section>
    <x-photo-viewer />
@endsection
