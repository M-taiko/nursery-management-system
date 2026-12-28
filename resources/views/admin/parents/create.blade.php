@extends('layouts.app')

@section('title', 'ولي أمر جديد')

@section('content')
    <x-z.page-head title="إضافة ولي أمر" desc="حساب يرى به أبناءه وفواتيرهم — يُنشأ بدور ولي الأمر في هذه الروضة" />

    <section class="z-section">
        <x-z.card>
            @include('admin.parents._form')
        </x-z.card>
    </section>
@endsection
