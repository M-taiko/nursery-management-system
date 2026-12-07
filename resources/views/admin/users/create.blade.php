@extends('layouts.app')

@section('title', 'موظف جديد')

@section('content')
    <x-z.page-head title="موظف جديد" desc="أضف عضواً إلى فريق العمل وحدد دوره وفرعه" />

    <section class="z-section">
        <x-z.card>
            @include('admin.users._form')
        </x-z.card>
    </section>
@endsection
