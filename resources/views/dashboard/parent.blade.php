@extends('layouts.app')

@section('title', 'بوابة الأهل')

@section('content')
    <x-z.page-head title="مرحباً {{ auth()->user()->name }}" :desc="now()->translatedFormat('l d F Y')">
        <x-slot:actions>
            <a class="z-btn" href="{{ route_exists('parent.invoices.index') ? route('parent.invoices.index') : route('dashboard') }}"><i class="pi pi-receipt"></i><span>فواتيري</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div><h2>{{ __('أبنائي اليوم') }}</h2><p class="z-section-hint">{{ __('حالة كل طفل الآن') }}</p></div>
        <div class="app-cards-grid">
            @forelse ($data['children'] as $child)
                <x-z.card>
                    <div class="app-child-card-head">
                        <span class="app-avatar">{{ $child->initials }}</span>
                        <div>
                            <a class="z-link" href="{{ route_exists('parent.children.show') ? route('parent.children.show', $child) : route('dashboard') }}">{{ $child->name }}</a>
                            <small class="app-muted">{{ $child->classroom?->name }} · {{ $child->age_label }}</small>
                        </div>
                        @if ($child->todayAttendance)
                            @if ($child->todayAttendance->check_in_at && ! $child->todayAttendance->check_out_at)
                                <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>داخل الروضة</span>
                            @elseif ($child->todayAttendance->check_out_at)
                                <span class="z-tag z-tag-info"><i class="pi pi-home"></i>غادر</span>
                            @else
                                <x-z.status :value="$child->todayAttendance->status" />
                            @endif
                        @else
                            <span class="z-tag"><i class="pi pi-question-circle"></i>لم يُسجل</span>
                        @endif
                    </div>
                    @if ($child->todayAttendance?->check_in_at)
                        <div class="app-kv">
                            <span>{{ __('دخول') }}</span>
                            <span class="z-num">{{ $child->todayAttendance->check_in_at->format('H:i') }}</span>
                        </div>
                        @if ($child->todayAttendance->check_out_at)
                            <div class="app-kv">
                                <span>{{ __('خروج') }}</span>
                                <span class="z-num">{{ $child->todayAttendance->check_out_at->format('H:i') }}</span>
                            </div>
                        @endif
                    @endif
                </x-z.card>
            @empty
                <x-z.empty icon="pi-users" title="لا أبناء مسجلين" />
            @endforelse
        </div>
    </section>

    <section class="z-section">
        <div><h2>{{ __('ملخصي') }}</h2><p class="z-section-hint">{{ __('كل ما يخص أبنائي') }}</p></div>
        <div class="z-kpi-grid">
            <x-z.kpi label="تقييمات تلقيتها" :value="$data['total_evaluations']" tone="violet" icon="pi-star" />
            <x-z.kpi label="صور جديدة" :value="$data['total_photos']" tone="blue" icon="pi-image" />
            <x-z.kpi label="فواتير غير مسددة" :value="$data['pending_invoices']" tone="amber" icon="pi-receipt" :foot="'إجمالي ' . money($data['total_due'])" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="فواتير بانتظار السداد">
                @if ($data['pending_invoices_list']->isEmpty())
                    <x-z.empty icon="pi-check-circle" title="لا فواتير معلقة" hint="تم سداد كل الفواتير" />
                @else
                    <div class="z-ranked">
                        @foreach ($data['pending_invoices_list'] as $invoice)
                            @php($percent = (float) $invoice->total > 0 ? round((float) $invoice->paid_amount / (float) $invoice->total * 100) : 0)
                            <a class="z-ranked-row app-row" href="{{ route('parent.invoices.show', $invoice) }}">
                                <span class="z-ranked-name">
                                    <span>{{ $invoice->child?->name }} · {{ $invoice->invoice_number }}</span>
                                    <span class="z-mute z-num">متبقٍ {{ money($invoice->remaining_amount) }}</span>
                                </span>
                                <span class="z-ranked-pct z-num">{{ money($invoice->total) }}</span>
                                <span class="app-row-go"><i class="pi pi-arrow-left"></i></span>
                                <div class="z-ranked-bar"><i style="width:{{ $percent }}%"></i></div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-z.card>

            <x-z.card title="أحدث الصور" hint="لحظات أبنائك في الروضة">
                @if ($data['recent_photos']->isEmpty())
                    <x-z.empty icon="pi-image" title="لا صور بعد" />
                @else
                    <div class="app-photo-grid">
                        @foreach ($data['recent_photos']->take(6) as $photo)
                            <div class="app-photo-item"><x-z.media :photo="$photo" /></div>
                        @endforeach
                    </div>
                @endif
            </x-z.card>
        </div>
    </section>

    <section class="z-section">
        <div><h2>{{ __('آخر التقييمات') }}</h2><p class="z-section-hint">{{ __('تقييمات المعلمين لأبنائك') }}</p></div>
        <div class="z-table-wrap">
            @if ($data['recent_evaluations']->isEmpty())
                <x-z.empty icon="pi-star" title="لا تقييمات بعد" />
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
                                <td>
                                    <div class="z-cell">
                                        @if ($evaluation->child)
                                            <a class="app-row-link" href="{{ route('parent.children.show', $evaluation->child) }}">{{ $evaluation->child->name }}</a>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </td>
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
