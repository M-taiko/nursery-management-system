@extends('layouts.app')

@section('title', 'الإجازات')

@section('content')
    <x-z.page-head title="إجازات الموظفين" desc="طلبات الإجازة المعلقة والمعتمدة والرفض" />

    <section class="z-section">
        <div class="z-table-wrap">
            <div class="z-toolbar">
                <a class="z-btn z-btn-sm {{ $status === 'pending' ? '' : 'z-btn-outlined' }}" href="{{ route('admin.leaves.index', ['status' => 'pending']) }}"><i class="pi pi-hourglass"></i><span>معلقة</span></a>
                <a class="z-btn z-btn-sm {{ $status === 'approved' ? '' : 'z-btn-outlined' }}" href="{{ route('admin.leaves.index', ['status' => 'approved']) }}"><i class="pi pi-check-circle"></i><span>معتمدة</span></a>
                <a class="z-btn z-btn-sm {{ $status === 'rejected' ? '' : 'z-btn-outlined' }}" href="{{ route('admin.leaves.index', ['status' => 'rejected']) }}"><i class="pi pi-times-circle"></i><span>مرفوضة</span></a>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $leaves->total() }}</span>
            </div>

            @if ($leaves->isEmpty())
                <x-z.empty icon="pi-calendar-minus" title="لا إجازات {{ label($status) }}" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الموظف') }}</th>
                                <th>{{ __('النوع') }}</th>
                                <th class="is-num">{{ __('الأيام') }}</th>
                                <th>{{ __('من → إلى') }}</th>
                                <th>{{ __('السبب') }}</th>
                                <th>{{ __('الحالة') }}</th>
                                <th class="is-actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($leaves as $leave)
                                <tr>
                                    <td>
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $leave->user?->initials }}</span>
                                            <div>
                                                <span>{{ $leave->user?->name }}</span>
                                                <small class="app-muted">{{ __($leave->user?->roles->first()?->name ?? '') }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="z-tag z-tag-primary">{{ label($leave->type) }}</span></td>
                                    <td class="is-num z-num">{{ $leave->days }}</td>
                                    <td class="z-num"><span dir="ltr">{{ $leave->start_date->format('Y-m-d') }} → {{ $leave->end_date->format('Y-m-d') }}</span></td>
                                    <td><small class="app-muted">{{ $leave->reason }}</small></td>
                                    <td>
                                        <x-z.status :value="$leave->status" />
                                        @if ($leave->decider)
                                            <small class="app-muted">بواسطة {{ $leave->decider->name }}</small>
                                        @endif
                                    </td>
                                    <td class="is-actions">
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
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $leaves->links() }}
            @endif
        </div>
    </section>
@endsection
