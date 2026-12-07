@extends('layouts.app')

@section('title', 'مصروف جديد')

@section('content')
    <x-z.page-head title="تسجيل مصروف" desc="يُرحّل تلقائياً إلى سندات الصرف والتقارير المالية" />

    @include('admin.expenses._form')
@endsection
