@extends('layouts.app')

@section('title', 'الإجازات')

@section('content')
    <x-z.page-head title="إجازات الموظفين" desc="طلبات الإجازة المعلقة والمعتمدة والرفض" />

    <section class="z-section">
        <div class="z-table-wrap">
            <div class="z-list-toolbar">
                <nav class="z-seg z-seg-sm" aria-label="الحالة">
                    <a class="z-seg-item {{ $status === 'pending' ? 'is-checked' : '' }}" href="{{ route('admin.leaves.index', ['status' => 'pending']) }}" @if ($status === 'pending') aria-current="page" @endif><span><i class="pi pi-hourglass"></i>معلقة</span></a>
                    <a class="z-seg-item {{ $status === 'approved' ? 'is-checked' : '' }}" href="{{ route('admin.leaves.index', ['status' => 'approved']) }}" @if ($status === 'approved') aria-current="page" @endif><span><i class="pi pi-check-circle"></i>معتمدة</span></a>
                    <a class="z-seg-item {{ $status === 'rejected' ? 'is-checked' : '' }}" href="{{ route('admin.leaves.index', ['status' => 'rejected']) }}" @if ($status === 'rejected') aria-current="page" @endif><span><i class="pi pi-times-circle"></i>مرفوضة</span></a>
                </nav>
                <div class="z-list-toolbar-end">
                    <span class="z-badge">{{ $leaves->total() }}</span>
                </div>
            </div>

            @if ($leaves->isEmpty())
                <x-z.empty icon="pi-calendar-minus" title="لا إجازات {{ label($status) }}" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الموظف') }}</th>
                            <th>{{ __('النوع') }}</th>
                            <th class="is-num">{{ __('الأيام') }}</th>
                            <th>{{ __('من → إلى') }}</th>
                            <th class="is-wrap">{{ __('السبب') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leaves as $leave)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $leave->user?->initials }}</span>
                                            <div>
                                                <span>{{ $leave->user?->name }}</span>
                                                <small class="app-muted">{{ __($leave->user?->roles->first()?->name ?? '') }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="z-cell"><span class="z-tag z-tag-primary">{{ label($leave->type) }}</span></div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $leave->days }}</div></td>
                                <td class="z-num"><div class="z-cell"><span class="z-ltr-text" dir="ltr">{{ $leave->start_date->format('Y-m-d') }} → {{ $leave->end_date->format('Y-m-d') }}</span></div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $leave->reason }}</small></div></td>
                                <td>
                                    <div class="z-cell">
                                        <x-z.status :value="$leave->status" />
                                        @if ($leave->decider)
                                            <small class="app-muted">بواسطة {{ $leave->decider->name }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @if ($leave->status === 'pending')
                                            @can('manage leaves')
                                                <form method="POST" action="{{ route('admin.leaves.decide', $leave) }}" class="app-inline-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="decision" value="approved">
                                                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-check"></i><span>اعتماد</span></button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.leaves.decide', $leave) }}" class="app-inline-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="decision" value="rejected">
                                                    <button class="z-btn z-btn-sm z-btn-danger" type="submit"><i class="pi pi-times"></i><span>رفض</span></button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $leaves->links() }}
            @endif
        </div>
    </section>
@endsection
