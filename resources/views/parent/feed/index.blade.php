@extends('layouts.app')

@section('title', __('posts.title'))

@section('content')
    <div class="app-feed">
        <x-z.page-head :title="__('posts.title')" :desc="__('posts.guardian_description')" />
        @include('posts._filter')

        @forelse ($posts as $post)
            @include('posts._post', ['foot' => 'parent.feed._like'])
        @empty
            <x-z.empty class="app-panel" icon="pi-megaphone" :title="request('type') ? __('posts.empty_type') : __('posts.empty')" :hint="__('posts.empty_guardian')" />
        @endforelse
        {{ $posts->links() }}
    </div>
    <x-photo-viewer />
@endsection
