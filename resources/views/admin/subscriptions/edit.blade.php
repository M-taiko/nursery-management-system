@extends('layouts.app')

@section('title', 'تعديل اشتراك ' . $subscription->child->name)

@section('content')
    <x-z.page-head title="تعديل اشتراك {{ $subscription->child->name }}" desc="{{ $subscription->feePlan->name }} · منذ {{ $subscription->start_date->format('Y-m-d') }}" />

    @include('admin.subscriptions._form')
@endsection
