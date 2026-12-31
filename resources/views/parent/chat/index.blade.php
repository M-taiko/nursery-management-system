@extends('layouts.app')

@section('title', __('chat.office_title'))

@section('content')
    <div class="app-messenger is-single">
        @include('chat._thread', ['url' => route('parent.chat.index'), 'head' => 'parent.chat._head'])
    </div>
@endsection
