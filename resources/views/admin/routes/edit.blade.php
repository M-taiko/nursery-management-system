@extends('layouts.app')

@section('title', 'تعديل ' . $route->name)

@section('content')
    <x-z.page-head title="تعديل خط {{ $route->name }}" desc="{{ $route->vehicle_plate }} · {{ $route->stops->count() }} محطة" />

    <section class="z-section">
        <x-z.card>
            @include('admin.routes._form')
        </x-z.card>
    </section>
@endsection
