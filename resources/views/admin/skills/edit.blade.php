@extends('layouts.app')

@section('title', 'تعديل ' . $skill->name)

@section('content')
    <x-z.page-head title="تعديل مهارة" desc="{{ $skill->name }} · {{ label($skill->area) }}" />

    <section class="z-section">
        <x-z.card>
            @include('admin.skills._form')
        </x-z.card>
    </section>
@endsection
