@extends('layouts.app')

@section('title', 'إضافة مادة')

@section('content')
    <x-z.page-head title="إضافة مادة" desc="تعريف مادة أو نشاط دراسي جديد" />

    <section class="z-section">
        <x-z.card>
            @include('admin.subjects._form', ['subject' => new \App\Models\Subject()])
        </x-z.card>
    </section>
@endsection
