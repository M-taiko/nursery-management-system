@extends('layouts.app')

@section('title', 'سجل الرعاية')

@section('content')
    <x-z.page-head title="سجل الرعاية اليومي" desc="الوجبات والقيلولة لكل طفل — يظهر لولي الأمر" />

    <section class="z-section">
        <div class="z-kpi-grid">
            <x-z.kpi label="سجلات اليوم" :value="$logged" tone="emerald" icon="pi-clipboard" :foot="($children->count() - $logged) . ' لم يُسجل بعد'" />
            <x-z.kpi label="أطفال فصولي" :value="$children->count()" tone="blue" icon="pi-users" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($children->isEmpty())
                <x-z.empty icon="pi-clipboard" title="لا أطفال في فصولك" />
            @else
                @foreach ($children->chunk(6) as $row)
                    <div class="app-cards-grid">
                        @foreach ($row as $child)
                            @php($log = $child->todayCareLog->first())
                            <x-z.card>
                                <div class="app-child-card-head">
                                    <span class="app-avatar-sm">{{ $child->initials }}</span>
                                    <div>
                                        <span>{{ $child->name }}</span>
                                        <small class="app-muted">{{ $child->classroom?->name }}</small>
                                    </div>
                                    @if ($log)
                                        <span class="z-tag z-tag-good"><i class="pi pi-check"></i>سُجل</span>
                                    @endif
                                </div>

                                @if ($log)
                                    <div class="app-kv"><span>الوجبات</span>
                                        <span>
                                            @if ($log->breakfast)<span class="z-tag z-tag-info">فطور: {{ label($log->breakfast_rating) }}</span>@endif
                                            @if ($log->lunch)<span class="z-tag z-tag-info">غداء: {{ label($log->lunch_rating) }}</span>@endif
                                            @if ($log->snack)<span class="z-tag z-tag-info">سناك: {{ label($log->snack_rating) }}</span>@endif
                                            @if (! $log->breakfast && ! $log->lunch && ! $log->snack)<small class="app-muted">—</small>@endif
                                        </span>
                                    </div>
                                    @if ($log->nap_start)
                                        <div class="app-kv"><span>القيلولة</span>
                                            <span class="z-num">{{ $log->nap_start->format('H:i') }} → {{ $log->nap_end?->format('H:i') ?? '—' }}</span>
                                        </div>
                                    @endif
                                @endif

                                <form method="POST" action="{{ route('teacher.care.store') }}" class="app-form-grid" style="margin-top:12px">
                                    @csrf
                                    <input type="hidden" name="child_id" value="{{ $child->id }}">
                                    <input type="hidden" name="care_date" value="{{ now()->toDateString() }}">

                                    <label class="app-switch-field">
                                        <input type="checkbox" name="breakfast" value="1" @checked($log?->breakfast)>
                                        <span>فطور</span>
                                        <select class="z-input z-input-sm" name="breakfast_rating" aria-label="تقييم الفطور">
                                            @foreach (['all' => 'أكل كل شيء', 'most' => 'أكل معظمها', 'some' => 'أكل قليلاً', 'none' => 'لم يأكل'] as $rating => $ratingLabel)
                                                <option value="{{ $rating }}" @selected($log?->breakfast_rating === $rating)>{{ $ratingLabel }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="app-switch-field">
                                        <input type="checkbox" name="lunch" value="1" @checked($log?->lunch)>
                                        <span>غداء</span>
                                        <select class="z-input z-input-sm" name="lunch_rating" aria-label="تقييم الغداء">
                                            @foreach (['all' => 'أكل كل شيء', 'most' => 'أكل معظمها', 'some' => 'أكل قليلاً', 'none' => 'لم يأكل'] as $rating => $ratingLabel)
                                                <option value="{{ $rating }}" @selected($log?->lunch_rating === $rating)>{{ $ratingLabel }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="app-switch-field">
                                        <input type="checkbox" name="snack" value="1" @checked($log?->snack)>
                                        <span>سناك</span>
                                        <select class="z-input z-input-sm" name="snack_rating" aria-label="تقييم السناك">
                                            @foreach (['all' => 'أكل كل شيء', 'most' => 'أكل معظمها', 'some' => 'أكل قليلاً', 'none' => 'لم يأكل'] as $rating => $ratingLabel)
                                                <option value="{{ $rating }}" @selected($log?->snack_rating === $rating)>{{ $ratingLabel }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <div class="app-form-grid" style="grid-template-columns:1fr 1fr">
                                        <input class="z-input z-input-sm" type="time" name="nap_start" value="{{ $log?->nap_start?->format('H:i') }}" aria-label="بداية القيلولة">
                                        <input class="z-input z-input-sm" type="time" name="nap_end" value="{{ $log?->nap_end?->format('H:i') }}" aria-label="نهاية القيلولة">
                                    </div>
                                    <input class="z-input z-input-sm" type="text" name="notes" value="{{ $log?->notes }}" placeholder="ملاحظات…" aria-label="ملاحظات">
                                    <button type="submit" class="z-btn z-btn-sm"><i class="pi pi-check"></i><span>حفظ</span></button>
                                </form>
                            </x-z.card>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </div>
    </section>
@endsection
