@extends('layouts.app')

@section('title', 'مستخدم جديد')

@section('content')
    <x-z.page-head title="مستخدم جديد" desc="أضف حساباً بأي دور وفي أي روضة — أو مشرفاً على المنصة" />

    @include('platform.users._form')
@endsection
