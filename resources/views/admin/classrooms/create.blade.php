@extends('layouts.app')

@section('title', 'إضافة فصل')

@section('content')
    <x-z.page-head title="إضافة فصل" desc="تعريف فصل دراسي جديد في الحضانة" />

    <section class="z-section">
        <x-z.card>
            @include('admin.classrooms._form', ['classroom' => new \App\Models\Classroom()])
        </x-z-card>
    </section>
@endsection
