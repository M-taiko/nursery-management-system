@extends('layouts.app')

@section('title', $guardian->name)

@section('content')
    <div class="app-messenger is-open">
        @include('admin.chat._list')
        @include('chat._thread', ['url' => route('admin.chat.show', $guardian), 'head' => 'admin.chat._head'])
    </div>
@endsection
