@extends('layouts.app')

@section('title', 'التقرير اليومي')

@section('content')
    <x-z.page-head title="التقرير اليومي للفصل" desc="حصيلة تقييمات اليوم لكل طفل">
        <x-slot:actions>
            <form method="GET" class="z-toolbar" style="margin:0">
                <select class="z-input z-input-sm" name="classroom_id" aria-label="الفصل">
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected((string) $classroom->id === (string) $classroomId)>{{ $classroom->name }}</option>
                    @endforeach
                </select>
                <input class="z-input z-input-sm" type="date" name="date" value="{{ $date }}" aria-label="التاريخ">
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-calendar"></i><span>عرض</span></button>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if (collect($report)->isEmpty())
                <x-z.empty icon="pi-file" title="لا تقرير" hint="لا تقييمات لهذا الفصل في هذا التاريخ" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الطفل') }}</th>
                                <th>{{ __('المادة') }}</th>
                                <th>{{ __('مستوى الفهم') }}</th>
                                <th class="is-num">{{ __('النسبة') }}</th>
                                <th>{{ __('الواجب') }}</th>
                                <th>{{ __('ملاحظات') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- The report arrives grouped per child; keep the name on the child's first row only. --}}
                            @foreach ($report as $evaluations)
                                @foreach ($evaluations as $evaluation)
                                <tr>
                                    <td>{{ $loop->first ? $evaluation->child?->name : '' }}</td>
                                    <td>{{ $evaluation->subject?->name ?? '—' }}</td>
                                    <td><x-z.status :value="$evaluation->understanding_level" /></td>
                                    <td class="is-num z-num">{{ $evaluation->comprehension_percentage ? $evaluation->comprehension_percentage . '%' : '—' }}</td>
                                    <td>{{ $evaluation->homework ? label($evaluation->homework) : '—' }}</td>
                                    <td><small class="app-muted">{{ $evaluation->teacher_notes ? Str::limit($evaluation->teacher_notes, 50) : '—' }}</small></td>
                                </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
