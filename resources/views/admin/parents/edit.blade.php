@extends('layouts.app')

@section('title', 'تعديل ' . $parent->name)

@section('content')
    @php($children = $parent->children()->with('classroom')->orderBy('name')->get())

    <x-z.page-head title="تعديل {{ $parent->name }}" desc="{{ $children->pluck('name')->implode(' · ') ?: 'لا أبناء مسجلين بعد' }}" />

    <section class="z-section">
        <x-z.card>
            @include('admin.parents._form')
        </x-z.card>
    </section>
@endsection
