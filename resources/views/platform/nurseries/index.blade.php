@extends('layouts.app')

@section('title', 'الحضانات')

@section('content')
    <x-z.page-head title="الحضانات" desc="كل روضة على المنصة: من يديرها، فريقها، وهل تعمل أم موقوفة">
        <x-slot:actions>
            @if ($enteredId !== null)
                <form method="POST" action="{{ route('platform.leave') }}" class="app-inline-form">
                    @csrf
                    <button type="submit" class="z-btn z-btn-outlined"><i class="pi pi-sign-out"></i><span>الخروج من الروضة</span></button>
                </form>
            @endif
            <a class="z-btn" href="{{ route('platform.nurseries.create') }}"><i class="pi pi-plus"></i><span>حضانة جديدة</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($nurseries->isEmpty())
                <x-z.empty icon="pi-building" title="لا حضانات بعد" hint="أنشئ أول روضة ليظهر مديرها وبريدها هنا">
                    <x-slot:action>
                        <a class="z-btn" href="{{ route('platform.nurseries.create') }}"><i class="pi pi-plus"></i><span>حضانة جديدة</span></a>
                    </x-slot:action>
                </x-z.empty>
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الروضة') }}</th>
                            <th>{{ __('المدير') }}</th>
                            <th class="is-num">{{ __('الفروع') }}</th>
                            <th class="is-num">{{ __('المستخدمون') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($nurseries as $nursery)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <x-nursery-logo class="app-avatar app-avatar-sm" :nursery="$nursery" :size="32" alt="" />
                                            <div>
                                                <a href="{{ route('platform.nurseries.show', $nursery) }}">{{ $nursery->name }}</a>
                                                @if ($nursery->phone)
                                                    <small class="app-muted z-num">{{ $nursery->phone }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($nursery->admin)
                                            {{ $nursery->admin->name }}
                                            <small class="app-muted z-num">{{ $nursery->admin->email }}</small>
                                        @else
                                            <small class="app-muted">بدون مدير</small>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-num z-num"><div class="z-cell">{{ $nursery->branches_count }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $nursery->members_count }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        @if (! $nursery->is_active)
                                            <span class="z-tag z-tag-bad"><i class="pi pi-pause-circle"></i>موقوفة</span>
                                        @elseif ($nursery->id === $enteredId)
                                            <span class="z-tag z-tag-info"><i class="pi pi-sign-in"></i>أنت داخلها</span>
                                        @else
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشطة</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @unless ($nursery->id === $enteredId)
                                            <form method="POST" action="{{ route('platform.nurseries.enter', $nursery) }}" class="app-inline-form">
                                                @csrf
                                                <button type="submit" class="z-btn z-btn-sm z-btn-outlined" data-zad-tooltip="الدخول والعمل داخل هذه الروضة"><i class="pi pi-sign-in"></i></button>
                                            </form>
                                        @endunless
                                        <a class="z-btn z-btn-sm z-btn-text" href="{{ route('platform.nurseries.edit', $nursery) }}" data-zad-tooltip="تعديل الاسم والشعار" aria-label="تعديل {{ $nursery->name }}"><i class="pi pi-pencil"></i></a>
                                        <form method="POST" action="{{ route('platform.nurseries.active', $nursery) }}" class="app-inline-form">
                                            @csrf
                                            <button type="submit" class="z-btn z-btn-sm z-btn-text" data-zad-tooltip="{{ $nursery->is_active ? 'إيقاف الروضة' : 'تفعيل الروضة' }}" aria-label="{{ $nursery->is_active ? 'إيقاف' : 'تفعيل' }} {{ $nursery->name }}">
                                                <i class="pi {{ $nursery->is_active ? 'pi-pause' : 'pi-play' }}"></i>
                                            </button>
                                        </form>
                                        <button type="button" class="z-btn z-btn-sm z-btn-danger" data-zad-dialog-open="nursery-dlg-{{ $nursery->id }}" data-zad-tooltip="حذف الروضة" aria-label="حذف {{ $nursery->name }}"><i class="pi pi-trash"></i></button>
                                        <div class="z-dialog-mask" id="nursery-dlg-{{ $nursery->id }}">
                                            <div class="z-dialog" role="dialog" aria-modal="true">
                                                <div class="z-dialog-head">
                                                    <span class="z-dialog-title">حذف روضة {{ $nursery->name }}؟</span>
                                                    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                                                </div>
                                                <div class="z-dialog-body">
                                                    لن يستطيع فريقها ({{ $nursery->members_count }} حساباً) الدخول بعد الحذف. تبقى بياناتها محفوظة ويمكن استرجاعها من قاعدة البيانات.
                                                </div>
                                                <div class="z-dialog-foot">
                                                    <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إبقاء الروضة</span></button>
                                                    <form method="POST" action="{{ route('platform.nurseries.destroy', $nursery) }}" class="app-inline-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="z-btn z-btn-danger"><i class="pi pi-trash"></i><span>حذف الروضة</span></button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
