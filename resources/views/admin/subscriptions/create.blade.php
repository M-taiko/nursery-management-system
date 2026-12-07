@extends('layouts.app')

@section('title', 'اشتراك جديد')

@section('content')
    <x-z.page-head title="اشتراك جديد" desc="{{ $child ? 'لـ ' . $child->name . ' — ' . $child->stage?->name : 'اختر الطفل والباقة والخدمات' }}" />

    @include('admin.subscriptions._form')
@endsection
