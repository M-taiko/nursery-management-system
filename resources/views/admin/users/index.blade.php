@extends('layouts.app')

@section('title', 'فريق العمل')

@section('content')
    <x-z.page-head title="فريق العمل" desc="الموظفون والأدوار والرواتب الأساسية">
        @can('manage users')
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.users.create') }}"><i class="pi pi-plus"></i><span>موظف جديد</span></a>
        </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-search">
                    <div class="z-field">
                        <i class="pi pi-search"></i>
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="الاسم أو البريد…">
                    </div>
                </div>
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الدور</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="role" aria-label="الدور">
                                <option value="">{{ __('كل الأدوار') }}</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" @selected(request('role') === $role)>{{ __($role) }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $staff->total() }}</span>
                </div>
            </form>

            @if ($staff->isEmpty())
                <x-z.empty icon="pi-users" title="لا موظفين" hint="أضف أول موظف لفريق العمل" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الموظف') }}</th>
                            <th>{{ __('الدور') }}</th>
                            <th>{{ __('الفرع') }}</th>
                            <th>{{ __('المسمى الوظيفي') }}</th>
                            @canany(['view payroll', 'manage users'])
                                <th class="is-num">{{ __('الراتب الأساسي') }}</th>
                            @endcanany
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $member->initials }}</span>
                                            <div>
                                                <span>{{ $member->name }}</span>
                                                <small class="app-muted">{{ $member->email }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="z-cell"><span class="z-tag z-tag-info">{{ __($member->roles->first()?->name ?? '—') }}</span></div></td>
                                <td><div class="z-cell">{{ $member->branch?->name ?? tenant()?->name }}</div></td>
                                <td><div class="z-cell">{{ $member->job_title ?? '—' }}</div></td>
                                @canany(['view payroll', 'manage users'])
                                    <td class="is-num z-num"><div class="z-cell">{{ $member->base_salary !== null ? money($member->base_salary) : '—' }}</div></td>
                                @endcanany
                                <td>
                                    <div class="z-cell">
                                        @if ($member->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag z-tag-bad"><i class="pi pi-ban"></i>موقوف</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @can('manage users')
                                            @if (isset($managedByPlatform[$member->id]))
                                                {{-- An account that sits in more than one nursery is changed from the platform, never from one of them. --}}
                                                @if (auth()->user()->is_super_admin)
                                                    <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('platform.users.edit', $member) }}" data-zad-tooltip="تعديل من المنصة"><i class="pi pi-pen-to-square"></i></a>
                                                @else
                                                    <span class="z-tag" data-zad-tooltip="حساب يتبع أكثر من روضة — يديره مشرف المنصة"><i class="pi pi-globe"></i>من المنصة</span>
                                                @endif
                                            @else
                                                <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.users.edit', $member) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                                @if ($member->id !== auth()->id())
                                                    <x-z.delete :action="route('admin.users.destroy', $member)" :name="$member->name" />
                                                @endif
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $staff->links() }}
            @endif
        </div>
    </section>
@endsection
