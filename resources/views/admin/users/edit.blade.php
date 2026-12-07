@extends('layouts.app')

@section('title', 'تعديل ' . $user->name)

@section('content')
    <x-z.page-head title="تعديل {{ $user->name }}" desc="{{ __($user->roles->first()?->name ?? '') }} · {{ $user->email }}" />

    <section class="z-section">
        <x-z.card>
            @include('admin.users._form')
        </x-z.card>
    </section>
@endsection
