@extends('layouts.app')

@section('title', 'إضافة طفل')

@section('content')
    <x-z.page-head title="إضافة طفل" desc="ملف كامل: البيانات الشخصية، ولي الأمر، الفصل والصحة" />

    @include('admin.children._form')
@endsection
