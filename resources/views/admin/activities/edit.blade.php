@extends('layouts.app')

@section('title', 'تعديل ' . $activity->title)

@section('content')
    <x-z.page-head title="تعديل نشاط" desc="{{ $activity->title }} · {{ $activity->activity_date->format('Y-m-d') }}" />

    <section class="z-section">
        <x-z.card>
            @include('admin.activities._form')
        </x-z.card>
    </section>
@endsection
