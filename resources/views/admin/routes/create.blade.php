@extends('layouts.app')

@section('title', 'خط جديد')

@section('content')
    <x-z.page-head title="خط مواصلات جديد" desc="بعد الإنشاء أضف المحطات ثم اسند الأطفال من ملفاتهم" />

    <section class="z-section">
        <x-z.card>
            @include('admin.routes._form', ['route' => new \App\Models\BusRoute()])
        </x-z.card>
    </section>
@endsection
