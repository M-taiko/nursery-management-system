@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')
    <x-z.page-head title="لوحة التحكم" :desc="tenant()?->name . ' · ' . now()->translatedFormat('l d F Y')" />

    @if (! empty($data['attention']))
        <section class="z-section">
            <div><h2>{{ __('يحتاج انتباهك') }}</h2><p class="z-section-hint">{{ __('أهم بنود اليوم التي تحتاج متابعة') }}</p></div>
            <div class="z-attention-grid">
                @foreach ($data['attention'] as $item)
                    <a class="z-attention tone-{{ ['overdue' => 'rose', 'expiring' => 'amber', 'absent_today' => 'violet', 'not_recorded' => 'sky'][$item['key']] ?? 'sky' }}" href="{{ route($item['route']) }}">
                        <span class="z-attention-chip"><i class="pi {{ ['overdue' => 'pi-exclamation-triangle', 'expiring' => 'pi-calendar-clock', 'absent_today' => 'pi-times-circle', 'not_recorded' => 'pi-clipboard'][$item['key']] ?? 'pi-bell' }}"></i></span>
                        <span class="z-attention-body">
                            <span class="z-attention-label">
                                {{ ['overdue' => 'فواتير متأخرة', 'expiring' => 'اشتراكات تنتهي خلال 30 يوماً', 'absent_today' => 'غائبون اليوم', 'not_recorded' => 'حضور لم يُسجل'][$item['key']] ?? $item['key'] }}
                                @isset($item['amount'])· <span class="z-num">{{ money($item['amount']) }}</span>@endisset
                            </span>
                            <span class="z-attention-value">{{ $item['count'] }}</span>
                        </span>
                        <i class="pi pi-arrow-left z-attention-arrow"></i>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="z-section">
        <div><h2>{{ __('نظرة اليوم') }}</h2><p class="z-section-hint">{{ __('الأطفال والحضور الآن') }}</p></div>
        <div class="z-kpi-grid">
            <x-z.kpi label="أطفال نشطون" :value="$data['children_total']" tone="blue" icon="pi-users" />
            @can('view attendance')
                <x-z.kpi label="حاضرون اليوم" :value="$data['children_present']" tone="emerald" icon="pi-check-circle" :foot="$data['children_inside'] . ' داخل الروضة الآن'" />
            @endcan
            @can('view attendance')
                <x-z.kpi label="غائبون اليوم" :value="$data['children_absent']" tone="rose" icon="pi-times-circle" />
            @endcan
            <x-z.kpi label="الفصول" :value="$data['classrooms_total']" tone="violet" icon="pi-objects-column" />
            <x-z.kpi label="المعلمون" :value="$data['teachers_total']" tone="teal" icon="pi-user" />
            <x-z.kpi label="أولياء الأمور" :value="$data['parents_total']" tone="sky" icon="pi-users" />
            @can('view invoices')
                <x-z.kpi label="اشتراكات نشطة" :value="$data['active_subscriptions']" tone="emerald" icon="pi-verified" :foot="$data['expiring_subscriptions'] . ' تنتهي قريباً'" />
            @endcan
            @can('view incidents')
                <x-z.kpi label="حوادث هذا الشهر" :value="$data['incidents_this_month']" tone="amber" icon="pi-shield" />
            @endcan
        </div>
    </section>

    @can('view reports')
    <section class="z-section">
        <div class="z-section-head">
            <div><h2>{{ __('الحركة المالية') }}</h2><p class="z-section-hint">{{ __('آخر 12 شهراً') }}</p></div>
            <div class="z-card-actions">
                <span class="z-tag z-tag-good"><i class="pi pi-circle-fill"></i>مقبوضات</span>
                <span class="z-tag z-tag-bad"><i class="pi pi-circle-fill"></i>مصروفات</span>
            </div>
        </div>
        <x-z.card title="المؤشرات المالية">
            <div class="z-kpi-grid">
                <x-z.kpi label="إجمالي المقبوضات" :value="compact_number($data['revenue_total'])" :unit="tenant()->currency" :exact="money($data['revenue_total'])" tone="emerald" icon="pi-money-bill" />
                <x-z.kpi label="محصل هذا الشهر" :value="compact_number($data['collected_this_month'])" :unit="tenant()->currency" :exact="money($data['collected_this_month'])" tone="teal" icon="pi-wallet" />
                <x-z.kpi label="إجمالي المصروفات" :value="compact_number($data['expenses_total'])" :unit="tenant()->currency" :exact="money($data['expenses_total'])" tone="rose" icon="pi-arrow-up-right" />
                <x-z.kpi label="صافي النتيجة" :value="compact_number($data['net_result'])" :unit="tenant()->currency" :exact="money($data['net_result'])" :tone="$data['net_result'] >= 0 ? 'violet' : 'red'" icon="pi-chart-line" />
                <x-z.kpi label="مستحق غير محصل" :value="compact_number($data['due_amount'])" :unit="tenant()->currency" :exact="money($data['due_amount'])" tone="amber" icon="pi-clock" />
                <x-z.kpi label="متأخرات" :value="compact_number($data['overdue_amount'])" :unit="tenant()->currency" :exact="money($data['overdue_amount'])" :foot="$data['overdue_invoices'] . ' فاتورة'" tone="red" icon="pi-exclamation-triangle" />
            </div>
        </x-z.card>
    </section>

    <section class="z-section">
        <x-z.card>
            <div class="z-chart z-chart--h80" data-zad-height="320"
                 data-zad-labels="{{ json_encode($data['money_labels']) }}"
                 data-zad-lines=' {!! json_encode([["color" => "#00bc7d", "values" => $data['money_in'], "fill" => 0.35, "width" => 2.5], ["color" => "#ff2056", "values" => $data['money_out'], "fill" => 0.25, "width" => 2.5]]) !!} '>
            </div>
        </x-z.card>
    </section>
    @endcan

    <section class="z-section">
        <div class="z-grid-main">
            @can('view invoices')
            <x-z.card title="آخر المدفوعات" hint="أحدث تحصيلات الفواتير">
                @if ($data['recent_payments']->isEmpty())
                    <x-z.empty icon="pi-money-bill" title="لا مدفوعات بعد" />
                @else
                    <div class="z-table-wrap">
                        <table class="z-table">
                            <tbody>
                                @foreach ($data['recent_payments'] as $payment)
                                    <tr>
                                        <td>
                                            <div class="z-cell">
                                                <a class="app-row-link" href="{{ route('admin.fees.show', $payment->feeInvoice) }}">
                                                    <div class="app-person-cell">
                                                        <span class="app-avatar-sm">{{ $payment->feeInvoice->child?->initials }}</span>
                                                        <div>
                                                            <span>{{ $payment->feeInvoice->child?->name }}</span>
                                                            <small class="app-muted z-num">{{ $payment->payment_date->format('Y-m-d') }} · {{ label($payment->payment_method) }}</small>
                                                        </div>
                                                    </div>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="is-num z-num" style="color:var(--z-good-text);font-weight:700"><div class="z-cell">{{ money($payment->amount) }}</div></td>
                                        <td class="app-row-go"><div class="z-cell"><i class="pi pi-arrow-left"></i></div></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-z.card>
            @endcan

            <x-z.card title="توزيع الأطفال على الفصول">
                <div class="z-ranked">
                    @forelse ($data['classroom_distribution'] as $classroom)
                        @php($percent = $data['children_total'] > 0 ? round($classroom->children_count / $data['children_total'] * 100) : 0)
                        <a class="z-ranked-row app-row" href="{{ route('admin.children.index', ['classroom_id' => $classroom->id]) }}">
                            <span class="z-ranked-name">
                                <span>{{ $classroom->name }}</span>
                                <span class="z-mute z-num">{{ $classroom->children_count }} طفلاً</span>
                            </span>
                            <span class="z-ranked-pct">{{ $percent }}%</span>
                            <span class="app-row-go"><i class="pi pi-arrow-left"></i></span>
                            <div class="z-ranked-bar"><i style="width:{{ $percent }}%"></i></div>
                        </a>
                    @empty
                        <x-z.empty icon="pi-objects-column" title="لا فصول" />
                    @endforelse
                </div>
            </x-z.card>
        </div>
    </section>

    @can('view evaluations')
    <section class="z-section">
        <div><h2>{{ __('آخر التقييمات') }}</h2><p class="z-section-hint">{{ __('تقييمات المعلمين اليومية') }}</p></div>
        <div class="z-table-wrap">
            @if ($data['recent_evaluations']->isEmpty())
                <x-z.empty icon="pi-star" title="لا تقييمات بعد" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('المادة') }}</th>
                            <th>{{ __('التقييم') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('المعلم') }}</th>
                            <th class="app-row-go"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['recent_evaluations'] as $evaluation)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        @if ($evaluation->child)
                                            <a class="app-row-link" href="{{ route('admin.children.show', $evaluation->child) }}">{{ $evaluation->child->name }}</a>
                                        @else
                                            —
                                        @endif
                                    </div>
                                </td>
                                <td><div class="z-cell">{{ $evaluation->subject?->name ?? '—' }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$evaluation->understanding_level" /></div></td>
                                <td class="z-num"><div class="z-cell">{{ $evaluation->evaluation_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell">{{ $evaluation->teacher?->name }}</div></td>
                                <td class="app-row-go"><div class="z-cell"><i class="pi pi-arrow-left"></i></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
    @endcan
@endsection
