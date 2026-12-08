@extends('layouts.app')

@section('title', 'تعديل ' . $stage->name)

@section('content')
    <x-z.page-head title="تعديل المرحلة" desc="{{ $stage->name }}" />

    <section class="z-section">
        <x-z.card>
            @include('admin.stages._form')
        </x-z.card>
    </section>
@endsection
