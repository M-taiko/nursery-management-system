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
            <form method="GET" class="z-toolbar">
                <select class="z-input z-input-sm" name="user_id" aria-label="الموظف">
                    <option value="">{{ __('كل الموظفين') }}</option>
                    @foreach ($staff as $member)
                        <option value="{{ $member->id }}" @selected((string) $member->id === request('user_id'))>{{ $member->name }}</option>
                    @endforeach
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $penalties->total() }}</span>
            </form>

            @if ($penalties->isEmpty())
                <x-z.empty icon="pi-minus-circle" title="لا خصومات" hint="لم يُسجل أي خصم بعد" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الموظف') }}</th>
                                <th class="is-num">{{ __('المبلغ') }}</th>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('السبب') }}</th>
                                <th>{{ __('سُجل بواسطة') }}</th>
                                <th class="is-actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($penalties as $penalty)
                                <tr>
                                    <td>
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $penalty->user?->initials }}</span>
                                            <div>
                                                <span>{{ $penalty->user?->name }}</span>
                                                <small class="app-muted">{{ __($penalty->user?->roles->first()?->name ?? '') }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="is-num z-num" style="color:var(--z-bad-text)">{{ money($penalty->amount) }}</td>
                                    <td class="z-num">{{ $penalty->penalty_date->format('Y-m-d') }}</td>
                                    <td>{{ $penalty->reason }}</td>
                                    <td>{{ $penalty->recorder?->name ?? '—' }}</td>
                                    <td class="is-actions">
                                        <x-z.delete :action="route('admin.penalties.destroy', $penalty)" :name="'خصم ' . $penalty->user?->name" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $penalties->links() }}
            @endif
        </div>
    </section>
@endsection
