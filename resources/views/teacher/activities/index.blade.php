@extends('layouts.app')

@section('title', 'الأنشطة')

@section('content')
    <x-z.page-head title="الأنشطة" desc="سجل أنشطة فصولي — تظهر لولي الأمر في البوابة" />

    <section class="z-section">
        <div class="z-grid-main">
            <div class="z-table-wrap">
                @if ($activities->isEmpty())
                    <x-z.empty icon="pi-bolt" title="لا أنشطة" hint="سجل أول نشاط من النموذج المجاور" />
                @else
                                        <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('النشاط') }}</th>
                                <th>{{ __('الفصل') }}</th>
                                <th>{{ __('المادة') }}</th>
                                <th>{{ __('التاريخ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activities as $activity)
                                <tr>
                                    <td>
                                        <div class="z-cell">
                                            <span>{{ $activity->title }}</span>
                                            @if ($activity->description)
                                                <small class="app-muted">{{ Str::limit($activity->description, 60) }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    <td><div class="z-cell">{{ $activity->classroom?->name }}</div></td>
                                    <td><div class="z-cell">{{ $activity->subject?->name ?? '—' }}</div></td>
                                    <td class="z-num"><div class="z-cell">{{ $activity->activity_date->format('Y-m-d') }}</div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    {{ $activities->links() }}
                @endif
            </div>

            @can('record activities')
            <x-z.card title="تسجيل نشاط" hint="يمارسه الأطفال اليوم">
                <form method="POST" action="{{ route('teacher.activities.store') }}" class="app-form-grid">
                    @csrf

                    <x-z.field label="عنوان النشاط" name="title" :value="old('title')" required />
                    <x-z.field label="التاريخ" name="activity_date" type="date" :value="old('activity_date', now()->toDateString())" required />
                    <x-z.select class="app-col-span-2" label="الفصل" name="classroom_id" :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('classroom_id', $classrooms->first()?->id)" required />
                    <x-z.select label="المادة (اختياري)" name="subject_id" :options="$subjects->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="old('subject_id')" placeholder="بدون مادة" />
                    <div class="app-col-span-2">
                        <x-z.textarea label="الوصف" name="description" :value="old('description')" />
                    </div>
                    <div class="app-form-actions app-col-span-2">
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>تسجيل النشاط</span></button>
                    </div>
                </form>
            </x-z.card>
            @endcan
        </div>
    </section>
@endsection
