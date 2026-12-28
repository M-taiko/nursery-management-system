@extends('layouts.app')

@section('title', 'لوحة المعلم')

@section('content')
    <x-z.page-head title="لوحة المعلم" :desc="auth()->user()->name . ' · ' . now()->translatedFormat('l d F Y')">
        <x-slot:actions>
            <a class="z-btn" href="{{ route_exists('teacher.attendance.index') ? route('teacher.attendance.index') : route('dashboard') }}"><i class="pi pi-verified"></i><span>تسجيل الحضور</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div><h2>{{ __('يومي مع الأطفال') }}</h2><p class="z-section-hint">{{ __('فصولي وأطفال اليوم') }}</p></div>
        <div class="z-kpi-grid app-kpi-grid-4">
            <x-z.kpi label="فصولي" :value="$data['classrooms']->count()" tone="violet" icon="pi-objects-column" />
            <x-z.kpi label="أطفالي" :value="$data['children_total']" tone="blue" icon="pi-users" />
            <x-z.kpi label="حاضرون اليوم" :value="$data['children_present']" tone="emerald" icon="pi-check-circle" />
            <x-z.kpi label="تقييمات اليوم" :value="$data['evaluations_today']" tone="amber" icon="pi-star" :foot="$data['photos_total'] . ' صورة رفعتها حتى الآن'" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="فصولي" hint="الأطفال النشطون في كل فصل">
                <div class="z-ranked">
                    @forelse ($data['classrooms'] as $classroom)
                        @php($percent = $data['children_total'] > 0 ? round($classroom->children_count / $data['children_total'] * 100) : 0)
                        <div class="z-ranked-row">
                            <span class="z-ranked-name">
                                <span>{{ $classroom->name }}</span>
                                <span class="z-mute z-num">{{ $classroom->children_count }} طفلاً</span>
                            </span>
                            <span class="z-ranked-pct">{{ $percent }}%</span>
                            <div class="z-ranked-bar"><i style="width:{{ $percent }}%"></i></div>
                        </div>
                    @empty
                        <x-z.empty icon="pi-objects-column" title="لا فصول مسندة" hint="اسأل الإدارة لإسناد فصول لك" />
                    @endforelse
                </div>
            </x-z.card>

            <x-z.card title="أنشطة اليوم" hint="ما يمارسه الأطفال في فصولي">
                @if ($data['today_activities']->isEmpty())
                    <x-z.empty icon="pi-bolt" title="لا أنشطة اليوم" hint="سجل نشاطاً من صفحة الأنشطة" />
                @else
                    <div class="z-ranked">
                        @foreach ($data['today_activities'] as $activity)
                            <div class="z-ranked-row">
                                <span class="z-ranked-name">
                                    <span>{{ $activity->title }}</span>
                                    <span class="z-mute">{{ $activity->classroom?->name }}</span>
                                </span>
                                <span class="z-ranked-pct z-num">{{ $activity->activity_date->format('d/m') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-z.card>
        </div>
    </section>

    <section class="z-section">
        <div><h2>{{ __('آخر تقييماتي') }}</h2><p class="z-section-hint">{{ __('تقييماتي اليومية للأطفال') }}</p></div>
        <div class="z-table-wrap">
            @if ($data['recent_evaluations']->isEmpty())
                <x-z.empty icon="pi-star" title="لا تقييمات بعد" hint="ابدأ من صفحة التقييمات" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('المادة') }}</th>
                            <th>{{ __('مستوى الفهم') }}</th>
                            <th class="is-num">{{ __('نسبة الفهم') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                            <th class="app-row-go"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['recent_evaluations'] as $evaluation)
                            <tr>
                                <td><div class="z-cell"><a class="app-row-link" href="{{ route('teacher.evaluations.index') }}">{{ $evaluation->child?->name }}</a></div></td>
                                <td><div class="z-cell">{{ $evaluation->subject?->name ?? '—' }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$evaluation->understanding_level" /></div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $evaluation->comprehension_percentage ? $evaluation->comprehension_percentage . '%' : '—' }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $evaluation->evaluation_date->format('Y-m-d') }}</div></td>
                                <td class="app-row-go"><div class="z-cell"><i class="pi pi-arrow-left"></i></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
