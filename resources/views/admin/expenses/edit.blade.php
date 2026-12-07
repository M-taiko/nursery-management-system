@extends('layouts.app')

@section('title', 'تعديل ' . $expense->number)

@section('content')
    <x-z.page-head title="تعديل المصروف {{ $expense->number }}" desc="{{ label($expense->category) }} · {{ $expense->expense_date->format('Y-m-d') }}" />

    @include('admin.expenses._form')
@endsection
