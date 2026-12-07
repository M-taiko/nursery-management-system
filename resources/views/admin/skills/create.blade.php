@extends('layouts.app')

@section('title', 'مهارة جديدة')

@section('content')
    <x-z.page-head title="مهارة جديدة" desc="تُقيَّم لكل طفل في تقرير المهارات" />

    <section class="z-section">
        <x-z.card>
            @include('admin.skills._form', ['skill' => new \App\Models\Skill()])
        </x-z.card>
    </section>
@endsection
