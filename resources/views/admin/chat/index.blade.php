@extends('layouts.app')

@section('title', __('chat.title'))

@section('content')
    <x-z.page-head :title="__('chat.title')" :desc="__('chat.description')" />

    <div class="app-messenger">
        @include('admin.chat._list')
        <section class="app-chat app-chat-idle">
            <div class="app-chat-empty">
                <span class="app-round-icon"><i class="pi pi-comments"></i></span>
                <b>{{ __('chat.pick') }}</b>
                <small class="app-muted">{{ __('chat.pick_hint') }}</small>
            </div>
        </section>
    </div>
@endsection
