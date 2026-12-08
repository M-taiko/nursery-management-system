@extends('layouts.app')

@section('title', 'إضافة مرحلة')

@section('content')
    <x-z.page-head title="إضافة مرحلة" desc="تعريف مرحلة دراسية جديدة في الحضانة" />

    <section class="z-section">
        <x-z.card>
            @include('admin.stages._form', ['stage' => new \App\Models\Stage()])
        </x-z.card>
    </section>
@endsection
