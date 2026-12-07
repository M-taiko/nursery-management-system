@extends('layouts.app')

@section('title', 'نشاط جديد')

@section('content')
    <x-z.page-head title="تسجيل نشاط" desc="يظهر لولي الأمر في بوابة الأهل" />

    <section class="z-section">
        <x-z.card>
            @include('admin.activities._form', ['activity' => new \App\Models\Activity()])
        </x-z.card>
    </section>
@endsection
