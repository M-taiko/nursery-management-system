@extends('layouts.app')

@section('title', 'تعديل ' . $classroom->name)

@section('content')
    <x-z.page-head title="تعديل الفصل" desc="{{ $classroom->name }}" />

    <section class="z-section">
        <x-z.card>
            @include('admin.classrooms._form')
        </x-z-card>
    </section>
@endsection
