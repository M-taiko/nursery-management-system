@extends('layouts.app')

@section('title', 'لوحة التحكم')

@section('content')
    <x-z.page-head title="لوحة التحكم" desc="كل الحضانات · {{ now()->translatedFormat('l d F Y') }}" />

    @if ($data['nurseries_total'] === 0)
        <section class="z-section">
            <x-z.empty icon="pi-building" title="لا حضانات على المنصة بعد" hint="أنشئ أول روضة ليظهر يومها هنا">
                <x-slot:action>
                    <a class="z-btn" href="{{ route('platform.nurseries.create') }}"><i class="pi pi-plus"></i><span>حضانة جديدة</span></a>
                </x-slot:action>
            </x-z.empty>
        </section>
    @else
        <section class="z-section">
            <div><h2>{{ __('يحتاج انتباهك') }}</h2><p class="z-section-hint">{{ __('أهم بنود اليوم على كل المنصة') }}</p></div>
            <div class="z-attention-grid app-attention-grid">
                @php
                    $notRecorded = max(0, $data['children_total'] - $data['attendance_recorded']);
                    $attention = array_values(array_filter([
                        ['tone' => 'rose', 'icon' => 'pi-pause-circle', 'label' => 'حضانات موقوفة', 'value' => $data['nurseries_suspended'], 'route' => route('platform.nurseries.index')],
                        ['tone' => 'amber', 'icon' => 'pi-exclamation-triangle', 'label' => 'فواتير متأخرة', 'value' => $data['overdue_invoices'], 'amount' => $data['overdue_total'], 'route' => null],
                        ['tone' => 'violet', 'icon' => 'pi-user-minus', 'label' => 'حسابات بلا روضة', 'value' => $data['unassigned_accounts'], 'route' => route('platform.users.index', ['nursery' => 'none'])],
                        ['tone' => 'sky', 'icon' => 'pi-clipboard', 'label' => 'حضور لم يُسجل اليوم', 'value' => $notRecorded, 'route' => null],
                    ], fn (array $item) => $item['value'] > 0));
                @endphp

                @forelse ($attention as $item)
                    @if ($item['route'])
                        <a class="z-attention tone-{{ $item['tone'] }}" href="{{ $item['route'] }}">
                    @else
                        <div class="z-attention tone-{{ $item['tone'] }}">
                    @endif
                        <span class="z-attention-chip"><i class="pi {{ $item['icon'] }}"></i></span>
                        <span class="z-attention-body">
                            <span class="z-attention-label">
                                {{ $item['label'] }}
                                @isset($item['amount'])<span class="z-num">· {{ money($item['amount']) }}</span>@endisset
                            </span>
                            <span class="z-attention-value">{{ $item['value'] }}</span>
                        </span>
                        @if ($item['route'])<i class="pi pi-arrow-left z-attention-arrow"></i>@endif
                    @if ($item['route'])</a>@else</div>@endif
                @empty
                    <div class="z-attention tone-emerald">
                        <span class="z-attention-chip"><i class="pi pi-check-circle"></i></span>
                        <span class="z-attention-body">
                            <span class="z-attention-label">لا شيء عالق اليوم</span>
                            <span class="z-attention-value">—</span>
                        </span>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="z-section">
            <div><h2>{{ __('نظرة اليوم') }}</h2><p class="z-section-hint">{{ __('الأطفال والحضور الآن في كل الحضانات') }}</p></div>
            <div class="z-kpi-grid">
                <x-z.kpi label="حضانات على المنصة" :value="$data['nurseries_total']" tone="blue" icon="pi-building" :foot="$data['nurseries_working'] . ' تعمل الآن'" />
                <x-z.kpi label="أطفال نشطون" :value="$data['children_total']" tone="emerald" icon="pi-users" />
                <x-z.kpi label="حاضرون اليوم" :value="$data['children_present']" tone="teal" icon="pi-check-circle" :foot="$data['children_inside'] . ' داخل الحضانات الآن'" />
                <x-z.kpi label="غائبون اليوم" :value="$data['children_absent']" tone="rose" icon="pi-times-circle" />
                <x-z.kpi label="حسابات داخل الحضانات" :value="$data['members_total']" tone="violet" icon="pi-user" :foot="$data['unassigned_accounts'] . ' بلا روضة'" />
                <x-z.kpi label="مستحق غير محصل" :value="compact_number($data['due_total'])" :unit="$data['currency']" :exact="money($data['due_total'], $data['currency'])" tone="amber" icon="pi-clock" />
            </div>
        </section>

        <section class="z-section">
            <div class="z-section-head">
                <div><h2>{{ __('الحضانات اليوم') }}</h2><p class="z-section-hint">{{ __('كل روضة: أطفالها وحضورها ومتأخراتها') }}</p></div>
                <div class="z-card-actions">
                    <a class="z-link" href="{{ route('platform.nurseries.index') }}">كل الحضانات</a>
                </div>
            </div>
            <div class="z-table-wrap">
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الروضة') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-num">{{ __('الأطفال') }}</th>
                            <th>{{ __('حضور اليوم') }}</th>
                            <th class="is-num">{{ __('المتأخرات') }}</th>
                            <th class="is-num">{{ __('الحسابات') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['rows'] as $row)
                            @php($percent = $row['children'] > 0 ? (int) round($row['present'] / $row['children'] * 100) : 0)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <a class="app-person-cell app-row-link" href="{{ route('platform.nurseries.show', $row['nursery']) }}">
                                            <x-nursery-logo class="app-avatar app-avatar-sm" :nursery="$row['nursery']" :size="32" alt="" />
                                            <div>
                                                <span>{{ $row['nursery']->name }}</span>
                                                <small class="app-muted">{{ $row['recorded'] . ' طفلاً مُسجَّل حضوره' }}</small>
                                            </div>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($row['nursery']->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشطة</span>
                                        @else
                                            <span class="z-tag z-tag-bad"><i class="pi pi-pause-circle"></i>موقوفة</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-num z-num"><div class="z-cell">{{ $row['children'] }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-attendance-cell">
                                            <span class="z-num">{{ $row['present'] }} <small class="app-muted">حاضر</small> · {{ $row['absent'] }} <small class="app-muted">غائب</small></span>
                                            <span class="z-ranked-bar"><i style="width:{{ $percent }}%"></i></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="is-num z-num">
                                    <div class="z-cell">
                                        @if ($row['overdue'] > 0)
                                            <span class="app-overdue">{{ money($row['overdue'], $row['nursery']->currency) }}</span>
                                            <small class="app-muted">{{ $row['overdueInvoices'] }} فاتورة</small>
                                        @else
                                            <small class="app-muted">—</small>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-num z-num"><div class="z-cell">{{ $row['members'] }}</div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-text" href="{{ route('platform.nurseries.show', $row['nursery']) }}" data-zad-tooltip="تفاصيل الروضة" aria-label="تفاصيل {{ $row['nursery']->name }}"><i class="pi pi-eye"></i></a>
                                        <form method="POST" action="{{ route('platform.nurseries.enter', $row['nursery']) }}" class="app-inline-form">
                                            @csrf
                                            <button type="submit" class="z-btn z-btn-sm z-btn-outlined" data-zad-tooltip="الدخول والعمل داخل هذه الروضة"><i class="pi pi-sign-in"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="app-grid app-grid-2">
            <section class="z-section">
                <x-z.card title="أكثر الحضانات متأخرات" hint="ما زال مستحقاً على أولياء الأمور">
                    @forelse ($data['worst_overdue'] as $row)
                        @php($top = $data['worst_overdue']->first()['overdue'])
                        <a class="z-ranked-row app-row" href="{{ route('platform.nurseries.show', $row['nursery']) }}">
                            <span class="z-ranked-name">
                                <span>{{ $row['nursery']->name }}</span>
                                <span class="z-mute z-num">{{ money($row['overdue'], $row['nursery']->currency) }}</span>
                            </span>
                            <span class="z-ranked-pct">{{ $top > 0 ? (int) round($row['overdue'] / $top * 100) : 0 }}%</span>
                            <div class="z-ranked-bar"><i style="width:{{ $top > 0 ? (int) round($row['overdue'] / $top * 100) : 0 }}%;--bar:var(--z-bad-text)"></i></div>
                        </a>
                    @empty
                        <x-z.empty icon="pi-check-circle" title="لا متأخرات على أي روضة" />
                    @endforelse
                </x-z.card>
            </section>

            <section class="z-section">
                <x-z.card title="آخر الحركة" hint="أحدث عمليات كل الحضانات">
                    <x-slot:actions>
                        <a class="z-link" href="{{ route('admin.audit.index') }}">السجل الكامل</a>
                    </x-slot:actions>
                    @forelse ($data['latest_activity'] as $entry)
                        <a class="z-attention" href="{{ route('admin.audit.index', ['nursery' => $entry['nursery_id']]) }}">
                            <span class="z-attention-chip tone-{{ $entry['tone'] }}">
                                <i class="pi {{ $entry['icon'] }}"></i>
                            </span>
                            <span class="z-attention-body">
                                <span class="z-attention-label">
                                    {{ $entry['who'] }}
                                    <span class="z-num">· {{ $entry['nursery'] }}</span>
                                </span>
                                <span class="z-attention-value">{{ $entry['change'] }}</span>
                            </span>
                            <i class="pi pi-arrow-left z-attention-arrow"></i>
                        </a>
                    @empty
                        <x-z.empty icon="pi-history" title="لا حركة بعد" />
                    @endforelse
                </x-z.card>
            </section>
        </div>
    @endif
@endsection
