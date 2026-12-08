@extends('layouts.app')

@section('title', $child->name)

@section('content')
    <x-z.page-head :title="$child->name" :desc="$child->classroom?->name . ' · ' . $child->age_label">
        <x-slot:actions>
            <a class="z-btn z-btn-outlined" href="{{ route('parent.children.index') }}"><i class="pi pi-arrow-left"></i><span>كل أبنائي</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="بيانات الطفل">
                <div class="app-kv"><span>{{ __('المرحلة') }}</span><span>{{ $child->stage?->name ?? '—' }}</span></div>
                <div class="app-kv"><span>{{ __('الفصل') }}</span><span>{{ $child->classroom?->name ?? '—' }}</span></div>
                <div class="app-kv"><span>{{ __('تاريخ الميلاد') }}</span><span class="z-num">{{ $child->birth_date?->format('Y-m-d') }}</span></div>
                <div class="app-kv"><span>{{ __('الجنس') }}</span><span>{{ label($child->gender) }}</span></div>
                @if ($child->notes)
                    <div class="app-kv"><span>{{ __('ملاحظات') }}</span><small class="app-muted">{{ $child->notes }}</small></div>
                @endif
            </x-z.card>

            <x-z.card title="آخر تقييمات المعلمين">
                @if ($child->evaluations->isEmpty())
                    <x-z.empty icon="pi-star" title="لا تقييمات بعد" />
                @else
                    <div class="z-ranked">
                        @foreach ($child->evaluations->sortByDesc('evaluation_date')->take(5) as $evaluation)
                            <div class="z-ranked-row">
                                <span class="z-ranked-name">
                                    <span>{{ $evaluation->subject?->name ?? 'تقييم عام' }}</span>
                                    <span class="z-mute">{{ $evaluation->teacher?->name }}</span>
                                </span>
                                <span class="z-ranked-pct z-num">{{ $evaluation->evaluation_date->format('d/m') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-z.card>
        </div>
    </section>

    <section class="z-section">
        <div><h2>{{ __('متابعة شاملة') }}</h2><p class="z-section-hint">{{ __('كل ما يخص ') }}{{ $child->name }}</p></div>
        <div class="z-attention-grid">
            <a class="z-attention tone-sky" href="{{ route('parent.attendance.index', ['child' => $child->id]) }}">
                <span class="z-attention-chip"><i class="pi pi-verified"></i></span>
                <span class="z-attention-body">
                    <span class="z-attention-label">{{ __('الحضور والانصراف') }}</span>
                    <span class="z-attention-value"><i class="pi pi-arrow-left z-attention-arrow"></i></span>
                </span>
            </a>
            <a class="z-attention tone-emerald" href="{{ route('parent.care.index', ['child' => $child->id]) }}">
                <span class="z-attention-chip"><i class="pi pi-apple"></i></span>
                <span class="z-attention-body">
                    <span class="z-attention-label">{{ __('الوجبات والقيلولة') }}</span>
                    <span class="z-attention-value"><i class="pi pi-arrow-left z-attention-arrow"></i></span>
                </span>
            </a>
            <a class="z-attention tone-violet" href="{{ route('parent.evaluations.index', ['child' => $child->id]) }}">
                <span class="z-attention-chip"><i class="pi pi-star"></i></span>
                <span class="z-attention-body">
                    <span class="z-attention-label">{{ __('التقييمات الدراسية') }}</span>
                    <span class="z-attention-value"><i class="pi pi-arrow-left z-attention-arrow"></i></span>
                </span>
            </a>
            <a class="z-attention tone-amber" href="{{ route('parent.assessments.index', ['child' => $child->id]) }}">
                <span class="z-attention-chip"><i class="pi pi-bolt"></i></span>
                <span class="z-attention-body">
                    <span class="z-attention-label">{{ __('تقرير المهارات') }}</span>
                    <span class="z-attention-value"><i class="pi pi-arrow-left z-attention-arrow"></i></span>
                </span>
            </a>
            <a class="z-attention tone-teal" href="{{ route('parent.photos.index', ['child' => $child->id]) }}">
                <span class="z-attention-chip"><i class="pi pi-image"></i></span>
                <span class="z-attention-body">
                    <span class="z-attention-label">{{ __('الصور') }}</span>
                    <span class="z-attention-value"><i class="pi pi-arrow-left z-attention-arrow"></i></span>
                </span>
            </a>
            <a class="z-attention tone-rose" href="{{ route('parent.invoices.index', ['child' => $child->id]) }}">
                <span class="z-attention-chip"><i class="pi pi-receipt"></i></span>
                <span class="z-attention-body">
                    <span class="z-attention-label">{{ __('الفواتير') }}</span>
                    <span class="z-attention-value"><i class="pi pi-arrow-left z-attention-arrow"></i></span>
                </span>
            </a>
        </div>
    </section>

    <section class="z-section">
        <div><h2>{{ __('آخر الصور') }}</h2><p class="z-section-hint">{{ __('لحظات ') }}{{ $child->name }}{{ __(' في الروضة') }}</p></div>
        @if ($child->photos->isEmpty())
            <x-z.empty icon="pi-image" title="لا صور بعد" />
        @else
            <div class="app-photo-grid">
                @foreach ($child->photos->sortByDesc('photo_date')->take(6) as $photo)
                    <div class="app-photo-item">
                        <img src="{{ $photo->photo_url }}" alt="{{ $child->name }}" loading="lazy">
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
