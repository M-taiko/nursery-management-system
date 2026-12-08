@extends('layouts.app')

@section('title', 'تعديل ' . $subject->name)

@section('content')
    <x-z.page-head title="تعديل المادة" desc="{{ $subject->name }}" />

    <section class="z-section">
        <x-z.card>
            @include('admin.subjects._form')
        </x-z.card>
    </section>
@endsection
