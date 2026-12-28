@extends('layouts.app')

@section('title', 'تقرير مهارات أبنائي')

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
    <x-z.page-head title="تقرير المهارات" desc="مستوى إتقان أبنائي للمهارات">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الطفل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="child" aria-label="الطفل">
                                <option value="">{{ __('كل الأبناء') }}</option>
                                @foreach ($children as $child)
                                    <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الفترة</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="period" aria-label="الفترة">
                                @foreach ($periods as $p)
                                    <option value="{{ $p }}" @selected($p === $period)>{{ $p }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
                </div>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        @if ($assessments->isEmpty())
            <x-z.empty icon="pi-star" title="لا تقييمات مهارات" hint="لا تقييمات لـ {{ $period }}" />
        @else
            <div class="app-cards-grid">
                @foreach ($assessments as $childId => $childAssessments)
                    @php($child = $children->firstWhere('id', $childId) ?? $childAssessments->first()?->child)
                    <x-z.card>
                        <div class="app-child-card-head">
                            <span class="app-avatar">{{ $child?->initials }}</span>
                            <div>
                                <span>{{ $child?->name }}</span>
                                <small class="app-muted">{{ $period }}</small>
                            </div>
                            @php($avg = round($childAssessments->avg('level'), 1))
                            <span class="z-tag {{ ($levelMap[round($avg)] ?? $levelMap[3])[1] }} z-num">{{ $avg }}/5</span>
                        </div>
                        <div class="z-ranked">
                            @foreach ($childAssessments as $assessment)
                                @php([$levelLabel, $levelClass] = $levelMap[$assessment->level] ?? $levelMap[3])
                                @php($percent = round($assessment->level / 5 * 100))
                                <div class="z-ranked-row">
                                    <span class="z-ranked-name"><span>{{ $assessment->skill?->name }}</span></span>
                                    <span class="z-tag {{ $levelClass }}">{{ $levelLabel }}</span>
                                    <div class="z-ranked-bar"><i style="width:{{ $percent }}%"></i></div>
                                </div>
                            @endforeach
                        </div>
                    </x-z.card>
                @endforeach
            </div>
        @endif
    </section>
@endsection
