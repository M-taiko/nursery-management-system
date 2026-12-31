@extends('layouts.app')

@section('title', __('posts.create'))

@section('content')
    <div class="app-feed">
        <x-z.page-head :title="__('posts.create')" :desc="__('posts.form_description')" />
        @include('admin.posts._form')
    </div>
@endsection
