@extends('layouts.app')

@section('title', 'التقرير المالي')

@section('content')
    <x-z.page-head :title="__('finance.title')" :desc="__('finance.description')">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">من</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="from" value="{{ $from }}" aria-label="من">
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">إلى</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="to" value="{{ $to }}" aria-label="إلى">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تحديث</span></button>
                </div>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div><h2>{{ __('الملخص') }}</h2><p class="z-section-hint">من {{ $from }} إلى {{ $to }}</p></div>
        <div class="z-kpi-grid">
            <x-z.kpi :label="__('finance.received')" :value="compact_number($revenue)" :unit="tenant()->currency" :exact="money($revenue)" tone="emerald" icon="pi-money-bill" />
            <x-z.kpi label="المصروفات" :value="compact_number($totalExpenses)" :unit="tenant()->currency" :exact="money($totalExpenses)" tone="rose" icon="pi-arrow-up-right" />
            <x-z.kpi :label="__('finance.available_cash')" :value="compact_number($net)" :unit="tenant()->currency" :exact="money($net)" :tone="$net >= 0 ? 'violet' : 'red'" icon="pi-chart-line" />
            <x-z.kpi label="مستحق غير محصّل" :value="compact_number($dueAmount)" :unit="tenant()->currency" :exact="money($dueAmount)" tone="amber" icon="pi-clock" />
            <x-z.kpi label="متأخرات" :value="compact_number($overdueAmount)" :unit="tenant()->currency" :exact="money($overdueAmount)" tone="red" icon="pi-exclamation-triangle" />
            <x-z.kpi label="الرواتب المدفوعة" :value="compact_number($salaries)" :unit="tenant()->currency" :exact="money($salaries)" tone="teal" icon="pi-briefcase" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-section-head"><div><h2>{{ __('التدفق النقدي') }}</h2><p class="z-section-hint">{{ __('الداخل والخارج خلال آخر 12 شهراً') }}</p></div>
            <div class="z-card-actions">
                <span class="z-tag z-tag-good"><i class="pi pi-circle-fill"></i>داخل</span>
                <span class="z-tag z-tag-bad"><i class="pi pi-circle-fill"></i>خارج</span>
            </div>
        </div>
        <div class="z-grid-main">
            <x-z.card>
                <div class="z-chart z-chart--h80" data-zad-height="320"
                     data-zad-labels="{{ json_encode($labels) }}"
                     data-zad-lines=' {!! json_encode([["color" => "#00bc7d", "values" => $moneyIn, "fill" => 0.35, "width" => 2.5], ["color" => "#ff2056", "values" => $moneyOut, "fill" => 0.25, "width" => 2.5]]) !!} '>
                </div>
            </x-z.card>

            <x-z.card title="المصروفات بالبنود" hint="من {{ $from }} إلى {{ $to }}">
                @if ($byCategory->isEmpty())
                    <x-z.empty icon="pi-money-bill" title="لا مصروفات في الفترة" />
                @else
                    <div class="z-ranked">
                        @foreach ($byCategory as $category => $amount)
                            @php($percent = $totalExpenses > 0 ? round($amount / $totalExpenses * 100) : 0)
                            <div class="z-ranked-row">
                                <span class="z-ranked-name">
                                    <span>{{ label($category) }}</span>
                                    <span class="z-mute z-num">{{ money($amount) }}</span>
                                </span>
                                <span class="z-ranked-pct">{{ $percent }}%</span>
                                <div class="z-ranked-bar"><i style="width:{{ $percent }}%"></i></div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-z.card>
        </div>
    </section>
@endsection
