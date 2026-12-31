@extends('layouts.app')

@section('title', 'التقرير اليومي')

@section('content')
    <x-z.page-head title="التقرير اليومي للفصل" desc="حصيلة تقييمات اليوم لكل طفل">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الفصل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="classroom_id" aria-label="الفصل">
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}" @selected((string) $classroom->id === (string) $classroomId)>{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">التاريخ</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="date" value="{{ $date }}" aria-label="التاريخ">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-calendar"></i><span>عرض</span></button>
                </div>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if (collect($report)->isEmpty())
                <x-z.empty icon="pi-file" title="لا تقرير" hint="لا تقييمات لهذا الفصل في هذا التاريخ" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('المادة') }}</th>
                            <th>{{ __('مستوى الفهم') }}</th>
                            <th class="is-num">{{ __('النسبة') }}</th>
                            <th>{{ __('الواجب') }}</th>
                            <th class="is-wrap">{{ __('ملاحظات') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- The report arrives grouped per child; keep the name on the child's first row only. --}}
                        @foreach ($report as $evaluations)
                            @foreach ($evaluations as $evaluation)
                            <tr>
                                <td><div class="z-cell">{{ $loop->first ? $evaluation->child?->name : '' }}</div></td>
                                <td><div class="z-cell">{{ $evaluation->subject?->name ?? '—' }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$evaluation->understanding_level" /></div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $evaluation->comprehension_percentage ? $evaluation->comprehension_percentage . '%' : '—' }}</div></td>
                                <td><div class="z-cell">{{ $evaluation->homework ? label($evaluation->homework === 'partial' ? 'homework_partial' : $evaluation->homework) : '—' }}</div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $evaluation->teacher_notes ? Str::limit($evaluation->teacher_notes, 50) : '—' }}</small></div></td>
                            </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
