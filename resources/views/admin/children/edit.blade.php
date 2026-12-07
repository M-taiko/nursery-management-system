@extends('layouts.app')

@section('title', 'تعديل: ' . $child->name)

@section('content')
    <x-z.page-head title="تعديل بيانات {{ $child->name }}" desc="{{ $child->stage->name }} — {{ $child->classroom->name }}">
        <x-slot:actions>
            <a class="z-btn z-btn-text" href="{{ route('admin.children.show', $child) }}"><i class="pi pi-eye"></i><span>عرض الملف</span></a>
        </x-slot:actions>
    </x-z.page-head>

    @include('admin.children._form')
@endsection
