@extends('layouts.app')

@section('title', 'المستخدمون')

@section('content')
    <x-z.page-head title="المستخدمون" desc="كل حساب على المنصة: اسمه وبريده ودوره وروضته — مشرفو المنصة ومدراء الحضانات وفرقها">
        <x-slot:actions>
            <a class="z-btn" href="{{ route('platform.users.create') }}"><i class="pi pi-plus"></i><span>مستخدم جديد</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <x-z.toolbar-search placeholder="ابحث بالاسم أو البريد…">
                <label class="z-list-toolbar-field">
                    <span class="z-list-toolbar-label">الروضة</span>
                    <select name="nursery" class="z-input z-input-sm z-list-toolbar-control">
                        <option value="">كل الحضانات</option>
                        <option value="none" @selected(request('nursery') === 'none')>بلا روضة</option>
                        @foreach ($nurseries as $nursery)
                            <option value="{{ $nursery->id }}" @selected(request('nursery') == $nursery->id)>{{ $nursery->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="z-list-toolbar-field">
                    <span class="z-list-toolbar-label">الدور</span>
                    <select name="role" class="z-input z-input-sm z-list-toolbar-control">
                        <option value="">كل الأدوار</option>
                        <option value="superadmin" @selected(request('role') === 'superadmin')>مشرف منصة</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(request('role') === $role)>{{ $role === 'Admin' ? 'مدير روضة' : $role }}</option>
                        @endforeach
                    </select>
                </label>
                <x-slot:actions>
                    <button type="submit" class="z-btn z-btn-sm"><i class="pi pi-search"></i><span>تصفية</span></button>
                </x-slot:actions>
            </x-z.toolbar-search>

            @if ($users->isEmpty())
                <x-z.empty icon="pi-users" title="لا مستخدمين مطابقين" hint="غيّر البحث أو أضف مستخدماً جديداً" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الاسم') }}</th>
                            <th>{{ __('البريد') }}</th>
                            <th>{{ __('الدور') }}</th>
                            <th>{{ __('الروضة') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $account->initials }}</span>
                                            <div>
                                                {{ $account->name }}
                                                @if ($account->phone)<small class="app-muted z-num">{{ $account->phone }}</small>@endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="z-num"><div class="z-cell">{{ $account->email }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        {{-- Each role names its nursery: an account may hold the same role in several. --}}
                                        @forelse (($memberships[$account->id] ?? []) as $nurseryName => $roleName)
                                            @if ($roleName === 'Admin')
                                                <span class="z-tag z-tag-info"><i class="pi pi-shield"></i>مدير · {{ $nurseryName }}</span>
                                            @else
                                                <span class="z-tag">{{ $roleName }} · {{ $nurseryName }}</span>
                                            @endif
                                        @empty
                                            @if ($account->is_super_admin)
                                                <span class="app-muted">خارج الحضانات</span>
                                            @else
                                                <span class="app-muted">بدون دور</span>
                                            @endif
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($account->is_super_admin)
                                            <span class="z-tag z-tag-primary"><i class="pi pi-globe"></i>مشرف منصة</span>
                                        @endif
                                        @forelse (($memberships[$account->id] ?? []) as $nurseryName => $roleName)
                                            <div>{{ $nurseryName }}</div>
                                        @empty
                                            @unless ($account->is_super_admin)
                                                <span class="app-muted">بلا روضة</span>
                                            @endunless
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($account->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-minus-circle"></i>موقوف</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-text" href="{{ route('platform.users.edit', $account) }}" data-zad-tooltip="تعديل" aria-label="تعديل {{ $account->name }}"><i class="pi pi-pencil"></i></a>
                                        @unless ($account->id === auth()->id())
                                            <button type="button" class="z-btn z-btn-sm z-btn-danger" data-zad-dialog-open="user-dlg-{{ $account->id }}" data-zad-tooltip="حذف" aria-label="حذف {{ $account->name }}"><i class="pi pi-trash"></i></button>
                                            <div class="z-dialog-mask" id="user-dlg-{{ $account->id }}">
                                                <div class="z-dialog" role="dialog" aria-modal="true">
                                                    <div class="z-dialog-head">
                                                        <span class="z-dialog-title">حذف {{ $account->name }}؟</span>
                                                        <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                                                    </div>
                                                    <div class="z-dialog-body">يُحذف الحساب نهائًيا ولا يستطيع صاحبه الدخول. سجلاته داخل الروضة تبقى.</div>
                                                    <div class="z-dialog-foot">
                                                        <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                                                        <form method="POST" action="{{ route('platform.users.destroy', $account) }}" class="app-inline-form">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="z-btn z-btn-danger"><i class="pi pi-trash"></i><span>حذف الحساب</span></button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $users->links() }}
            @endif
        </div>
    </section>
@endsection
