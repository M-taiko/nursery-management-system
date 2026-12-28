@extends('layouts.app')

@section('title', 'أولياء الأمور')

@section('content')
    <x-z.page-head title="أولياء الأمور" desc="حسابات أولياء الأمور: الدخول برقم الهاتف، وربط الأبناء بالحساب">
        @can('manage children')
            <x-slot:actions>
                <a class="z-btn" href="{{ route('admin.parents.create') }}"><i class="pi pi-plus"></i><span>ولي أمر جديد</span></a>
            </x-slot:actions>
        @endcan
    </x-z.page-head>

    @include('admin.parents._credentials')

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-search">
                    <div class="z-field">
                        <i class="pi pi-search"></i>
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="الاسم أو الهاتف أو البريد…">
                    </div>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $parents->total() }}</span>
                </div>
            </form>

            @if ($parents->isEmpty())
                <x-z.empty icon="pi-address-book" title="لا أولياء أمور" hint="أنشئ حساب ولي أمر، أو أضفه أثناء إنشاء ملف طفل" />
            @else
                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('ولي الأمر') }}</th>
                            <th>{{ __('الهاتف') }}</th>
                            <th>{{ __('الأبناء') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($parents as $parent)
                            @php($children = $parent->children->sortBy('name'))
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $parent->initials }}</span>
                                            <div>
                                                <span>{{ $parent->name }}</span>
                                                <small class="app-muted">{{ $parent->email ?? 'دخول برقم الهاتف' }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        <span class="z-num z-ltr-text" dir="ltr">{{ $parent->phone ?? '—' }}</span>
                                        @if (App\Support\PhoneNumber::whatsappLink($parent->phone))
                                            <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ App\Support\PhoneNumber::whatsappLink($parent->phone) }}" target="_blank" rel="noopener" data-zad-tooltip="مراسلة عبر واتساب"><i class="pi pi-send"></i></a>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        <span class="z-tag">{{ $children->count() }}</span>
                                        <small class="app-muted">{{ $children->map(fn ($child) => $child->name)->implode(' · ') }}</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($parent->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag z-tag-bad"><i class="pi pi-ban"></i>موقوف</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @can('manage children')
                                            <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.parents.edit', $parent) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                            <button type="button" class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-open="dlg-password-{{ $parent->id }}" data-zad-tooltip="كلمة مرور جديدة"><i class="pi pi-key"></i></button>
                                            <div class="z-dialog-mask" id="dlg-password-{{ $parent->id }}">
                                                <div class="z-dialog" role="dialog" aria-modal="true" aria-labelledby="dlg-password-{{ $parent->id }}-title">
                                                    <div class="z-dialog-head">
                                                        <span class="z-dialog-title" id="dlg-password-{{ $parent->id }}-title">كلمة مرور جديدة لـ {{ $parent->name }}</span>
                                                        <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                                                    </div>
                                                    <div class="z-dialog-body">تُستبدل كلمة المرور الحالية بأخرى تُعرض لك مرة واحدة لتُرسلها لولي الأمر.</div>
                                                    <div class="z-dialog-foot">
                                                        <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>{{ __('إلغاء') }}</span></button>
                                                        <form method="POST" action="{{ route('admin.parents.reset-password', $parent) }}" class="app-inline-form">
                                                            @csrf
                                                            <button type="submit" class="z-btn"><i class="pi pi-key"></i><span>تعيين</span></button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $parents->links() }}
            @endif
        </div>
    </section>
@endsection
