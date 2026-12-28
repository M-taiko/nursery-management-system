@extends('layouts.app')

@section('title', 'الخصومات')

@section('content')
    <x-z.page-head title="خصومات الموظفين" desc="تُخصم تلقائياً من مسير رواتب شهر الخصم">
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.penalties.create') }}"><i class="pi pi-plus"></i><span>خصم جديد</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الموظف</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="user_id" aria-label="الموظف">
                                <option value="">{{ __('كل الموظفين') }}</option>
                                @foreach ($staff as $member)
                                    <option value="{{ $member->id }}" @selected((string) $member->id === request('user_id'))>{{ $member->name }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $penalties->total() }}</span>
                </div>
            </form>

            @if ($penalties->isEmpty())
                <x-z.empty icon="pi-minus-circle" title="لا خصومات" hint="لم يُسجل أي خصم بعد" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الموظف') }}</th>
                            <th class="is-num">{{ __('المبلغ') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                            <th class="is-wrap">{{ __('السبب') }}</th>
                            <th>{{ __('سُجل بواسطة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penalties as $penalty)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $penalty->user?->initials }}</span>
                                            <div>
                                                <span>{{ $penalty->user?->name }}</span>
                                                <small class="app-muted">{{ __($penalty->user?->roles->first()?->name ?? '') }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="is-num z-num" style="color:var(--z-bad-text)"><div class="z-cell">{{ money($penalty->amount) }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $penalty->penalty_date->format('Y-m-d') }}</div></td>
                                <td class="is-wrap"><div class="z-cell">{{ $penalty->reason }}</div></td>
                                <td><div class="z-cell">{{ $penalty->recorder?->name ?? '—' }}</div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <x-z.delete :action="route('admin.penalties.destroy', $penalty)" :name="'خصم ' . $penalty->user?->name" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $penalties->links() }}
            @endif
        </div>
    </section>
@endsection
