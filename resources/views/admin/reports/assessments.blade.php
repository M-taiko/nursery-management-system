@extends('layouts.app')

@section('title', 'تقرير المهارات')

@php
    $levelMap = [
        5 => ['ممتاز', 'z-tag-good'],
        4 => ['جيد جداً', 'z-tag-info'],
        3 => ['جيد', 'z-tag-info'],
        2 => ['مقبول', 'z-tag-warn'],
        1 => ['يحتاج تحسين', 'z-tag-bad'],
    ];
@endphp

@section('content')
    <x-z.page-head title="تقرير المهارات" desc="مستوى إتقان المهارات لكل طفل خلال الفترة">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الفترة</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="period" aria-label="الفترة">
                                @foreach ($periods as $p)
                                    <option value="{{ $p }}" @selected($p === $period)>{{ $p }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الفصل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="classroom_id" aria-label="الفصل">
                                <option value="">{{ __('كل الفصول') }}</option>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}" @selected((string) $classroom->id === request('classroom_id'))>{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تحديث</span></button>
                </div>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    @if ($children->isEmpty())
        <section class="z-section">
            <x-z.empty icon="pi-star" title="لا أطفال مطابقين" hint="جرّب تغيير الفصل أو الفترة" />
        </section>
    @else
        <section class="z-section">
            <div><h2>{{ __('مستويات المهارات') }}</h2><p class="z-section-hint">{{ $period }}</p></div>
            <div class="app-cards-grid">
                @foreach ($children as $child)
                    @php($assessments = $child->skillAssessments)
                    <x-z.card>
                        <div class="app-child-card-head">
                            <span class="app-avatar">{{ $child->initials }}</span>
                            <div>
                                <a class="z-link" href="{{ route('admin.children.show', $child) }}">{{ $child->name }}</a>
                                <small class="app-muted">{{ $child->classroom?->name }} · {{ $child->age_label }}</small>
                            </div>
                            @if ($assessments->isNotEmpty())
                                @php($avg = round($assessments->avg('level'), 1))
                                <span class="z-tag {{ ($levelMap[round($avg)] ?? $levelMap[3])[1] }} z-num">{{ $avg }}/5</span>
                            @endif
                        </div>

                        @if ($assessments->isEmpty())
                            <x-z.empty icon="pi-star" title="لم تُقيَّم بعد" hint="لا تقييمات مسجلة في {{ $period }}" />
                        @else
                            <div class="z-ranked">
                                @foreach ($assessments as $assessment)
                                    @php([$levelLabel, $levelTone] = $levelMap[$assessment->level] ?? $levelMap[3])
                                    @php($percent = round($assessment->level / 5 * 100))
                                    <div class="z-ranked-row">
                                        <span class="z-ranked-name"><span>{{ $assessment->skill?->name }}</span></span>
                                        <span class="z-tag {{ $levelTone }}">{{ $levelLabel }}</span>
                                        <div class="z-ranked-bar"><i style="width:{{ $percent }}%"></i></div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-z.card>
                @endforeach
            </div>
        </section>
    @endif
@endsection
