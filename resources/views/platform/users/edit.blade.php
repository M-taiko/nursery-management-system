@extends('layouts.app')

@section('title', 'تعديل ' . $user->name)

@section('content')
    <x-z.page-head title="تعديل {{ $user->name }}" desc="{{ $user->email }} · {{ $user->tenant?->name ?? 'بلا روضة' }}" />

    @include('platform.users._form')
@endsection
