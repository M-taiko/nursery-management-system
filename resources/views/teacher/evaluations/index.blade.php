@extends('layouts.app')

@section('title', 'تقييماتي')

@section('content')
    <x-z.page-head title="تقييماتي اليومية" desc="متابعة تقدم أطفال فصولي">
        <x-slot:actions>
            <a class="z-btn z-btn-outlined" href="{{ route('teacher.evaluations.daily-report') }}"><i class="pi pi-file"></i><span>التقرير اليومي</span></a>
            @can('record evaluations')
            <a class="z-btn" href="{{ route('teacher.evaluations.create') }}"><i class="pi pi-plus"></i><span>تقييم جديد</span></a>
            @endcan
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الفصل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="classroom_id" aria-label="الفصل">
                                <option value="">{{ __('كل فصولي') }}</option>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}" @selected((string) $classroom->id === request('classroom_id'))>{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">المادة</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="subject_id" aria-label="المادة">
                                <option value="">{{ __('كل المواد') }}</option>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected((string) $subject->id === request('subject_id'))>{{ $subject->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">التاريخ</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="date" value="{{ request('date') }}" aria-label="التاريخ">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $evaluations->total() }}</span>
                </div>
            </form>

            @if ($evaluations->isEmpty())
                <x-z.empty icon="pi-star" title="لا تقييمات" hint="ابدأ بتقييم جديد" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('المادة') }}</th>
                            <th>{{ __('مستوى الفهم') }}</th>
                            <th class="is-num">{{ __('النسبة') }}</th>
                            <th>{{ __('الواجب') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($evaluations as $evaluation)
                            <tr>
                                <td><div class="z-cell">{{ $evaluation->child?->name }}</div></td>
                                <td><div class="z-cell">{{ $evaluation->subject?->name ?? '—' }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$evaluation->understanding_level" /></div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $evaluation->comprehension_percentage ? $evaluation->comprehension_percentage . '%' : '—' }}</div></td>
                                <td><div class="z-cell">{{ $evaluation->homework ? label($evaluation->homework === 'partial' ? 'homework_partial' : $evaluation->homework) : '—' }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $evaluation->evaluation_date->format('Y-m-d') }}</div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('teacher.evaluations.edit', $evaluation) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $evaluations->links() }}
            @endif
        </div>
    </section>
@endsection
