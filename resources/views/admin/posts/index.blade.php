@extends('layouts.app')

@section('title', __('posts.title'))

@section('content')
    <div class="app-feed">
        <x-z.page-head :title="__('posts.title')" :desc="__('posts.office_description')">
            <x-slot:actions>
                <a class="z-btn" href="{{ route('admin.posts.create') }}"><i class="pi pi-plus"></i><span>{{ __('posts.create') }}</span></a>
            </x-slot:actions>
        </x-z.page-head>
        @include('posts._filter')

        @forelse ($posts as $post)
            @include('posts._post', ['foot' => 'admin.posts._foot'])
        @empty
            <x-z.empty class="app-panel" icon="pi-megaphone" :title="request('type') ? __('posts.empty_type') : __('posts.empty')" :hint="__('posts.empty_office')" />
        @endforelse
        {{ $posts->links() }}
    </div>
    <x-photo-viewer />
@endsection
