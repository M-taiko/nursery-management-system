@extends('layouts.app')

@section('title', 'الحضور اليوم')

@section('content')
    <x-z.page-head title="كشف الحضور" desc="{{ $date->translatedFormat('l d F Y') }} — {{ current_branch()?->name ?? 'كل الفروع' }}">
        <x-slot:actions>
            @can('record attendance')
            <a class="z-btn z-btn-secondary" href="{{ route('admin.attendance.kiosk') }}"><i class="pi pi-qrcode"></i><span>بوابة QR</span></a>
            @endcan
            <a class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.attendance.index') }}" data-zad-tooltip="تحديث" aria-label="تحديث"><i class="pi pi-refresh"></i></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div><h2>ملخص اليوم</h2></div>
        <div class="z-kpi-grid">
            <x-z.kpi label="حاضرون" :value="$present" tone="emerald" icon="pi-check-circle" />
            <x-z.kpi label="غائبون" :value="$absent" tone="rose" icon="pi-times-circle" />
            <x-z.kpi label="داخل الحضانة الآن" :value="$inside" tone="sky" icon="pi-building" />
            <x-z.kpi label="لم يُسجل بعد" :value="$not_recorded" tone="amber" icon="pi-clock" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-table-wrap">
            <div class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <span class="z-tag"><i class="pi pi-verified"></i>{{ __('الأطفال') }}</span>
                </div>
                <div class="z-list-toolbar-end">
                    <span class="z-muted">{{ $children->count() }} طفل</span>
                </div>
            </div>

            <table class="z-table">
                <thead>
                    <tr>
                        <th>{{ __('الطفل') }}</th>
                        <th>{{ __('الفصل') }}</th>
                        <th>{{ __('الحالة') }}</th>
                        <th class="is-num">{{ __('الحضور') }}</th>
                        <th class="is-num">{{ __('الانصراف') }}</th>
                        <th>{{ __('استلمه') }}</th>
                        <th class="is-actions">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($children as $child)
                        @php($attendance = $child->todayAttendance)
                        <tr>
                            <td>
                                <div class="z-cell">
                                    <div class="app-person-cell">
                                        <img class="app-avatar app-avatar-sm" src="{{ $child->photo_url }}" width="32" height="32" alt="{{ $child->name }}">
                                        <a class="z-link" href="{{ route('admin.children.show', $child) }}">{{ $child->name }}</a>
                                    </div>
                                </div>
                            </td>
                            <td><div class="z-cell">{{ $child->classroom->name }}</div></td>
                            <td>
                                <div class="z-cell">
                                    @if ($attendance)
                                        <x-z.status :value="$attendance->status" />
                                    @else
                                        <span class="z-tag z-tag-warn"><i class="pi pi-clock"></i>لم يُسجل</span>
                                    @endif
                                </div>
                            </td>
                            <td class="is-num z-num" class="z-ltr-text" dir="ltr"><div class="z-cell">{{ $attendance?->check_in_at?->format('H:i') ?? '—' }}</div></td>
                            <td class="is-num z-num" class="z-ltr-text" dir="ltr"><div class="z-cell">{{ $attendance?->check_out_at?->format('H:i') ?? '—' }}</div></td>
                            <td><div class="z-cell">{{ $attendance?->released_to ?? '—' }}</div></td>
                            <td class="is-actions">
                                <div class="z-cell">
                                    @if ($attendance === null || $attendance->check_in_at === null)
                                        <form method="POST" action="{{ route('admin.attendance.check-in') }}" class="app-inline-form">
                                            @csrf
                                            <input type="hidden" name="child_id" value="{{ $child->id }}">
                                            <button type="submit" class="z-btn z-btn-sm"><i class="pi pi-arrow-circle-right"></i><span>حضور</span></button>
                                        </form>
                                    @elseif ($attendance->check_out_at === null)
                                        <form method="POST" action="{{ route('admin.attendance.check-out') }}" class="app-inline-form">
                                            @csrf
                                            <input type="hidden" name="child_id" value="{{ $child->id }}">
                                            <input class="z-input z-input-sm" type="text" name="released_to" placeholder="استلمه…" style="width:8rem" list="pickup-list-{{ $child->id }}">
                                            <datalist id="pickup-list-{{ $child->id }}">
                                                @foreach ($child->authorizedPickups()->active()->get() as $pickup)
                                                    <option value="{{ $pickup->name }}">{{ $pickup->relation }}</option>
                                                @endforeach
                                            </datalist>
                                            <button type="submit" class="z-btn z-btn-sm z-btn-secondary"><i class="pi pi-arrow-circle-left"></i><span>انصراف</span></button>
                                        </form>
                                    @else
                                        <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>مكتمل</span>
                                    @endif

                                    @if ($attendance === null || in_array($attendance->status, ['present', 'late'], strict: true))
                                        <form method="POST" action="{{ route('admin.attendance.mark') }}" class="app-inline-form">
                                            @csrf
                                            <input type="hidden" name="child_id" value="{{ $child->id }}">
                                            <input type="hidden" name="status" value="absent">
                                            <button type="submit" class="z-btn z-btn-sm z-btn-text" data-zad-tooltip="تسجيل غياب" aria-label="تسجيل غياب"><i class="pi pi-times-circle"></i></button>
                                        </form>
                                    @else
                                        {{-- A marked absence stays correctable until the day sheet is closed. --}}
                                        <form method="POST" action="{{ route('admin.attendance.mark') }}" class="app-inline-form">
                                            @csrf
                                            <input type="hidden" name="child_id" value="{{ $child->id }}">
                                            <input type="hidden" name="status" value="present">
                                            <button type="submit" class="z-btn z-btn-sm z-btn-text" data-zad-tooltip="تصحيح إلى حضور" aria-label="تصحيح إلى حضور"><i class="pi pi-check-circle"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
