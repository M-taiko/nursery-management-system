@extends('layouts.app')

@section('title', __('posts.edit'))

@section('content')
    <div class="app-feed">
        <x-z.page-head :title="__('posts.edit')" :desc="__('posts.form_description')" />
        @include('admin.posts._form')
    </div>
@endsection
