@extends('layouts.app')

@section('title', 'الأنشطة')

@section('content')
    <x-z.page-head title="الأنشطة" desc="ما يمارسه الأطفال يومياً من أنشطة تعليمية وترفيهية">
        @can('record activities')
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.activities.create') }}"><i class="pi pi-plus"></i><span>نشاط جديد</span></a>
        </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-search">
                    <div class="z-field">
                        <i class="pi pi-search"></i>
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="عنوان النشاط…">
                    </div>
                </div>
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الفصل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="classroom_id" aria-label="الفصل">
                                <option value="">{{ __('كل الفصول') }}</option>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}" @selected((string) $classroom->id === request('classroom_id'))>{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">من</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="from" value="{{ request('from') }}" aria-label="من">
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">إلى</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="to" value="{{ request('to') }}" aria-label="إلى">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $activities->total() }}</span>
                </div>
            </form>

            @if ($activities->isEmpty())
                <x-z.empty icon="pi-bolt" title="لا أنشطة" hint="سجل أول نشاط" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('النشاط') }}</th>
                            <th>{{ __('الفصل') }}</th>
                            <th>{{ __('المادة') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('بواسطة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activities as $activity)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <span>{{ $activity->title }}</span>
                                        @if ($activity->description)
                                            <small class="app-muted">{{ Str::limit($activity->description, 70) }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td><div class="z-cell">{{ $activity->classroom?->name ?? '—' }}</div></td>
                                <td><div class="z-cell">{{ $activity->subject?->name ?? '—' }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $activity->activity_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell">{{ $activity->recorder?->name ?? '—' }}</div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @can('record activities')
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.activities.edit', $activity) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                        <x-z.delete :action="route('admin.activities.destroy', $activity)" :name="'نشاط ' . $activity->title" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $activities->links() }}
            @endif
        </div>
    </section>
@endsection
