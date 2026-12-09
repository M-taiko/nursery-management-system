@extends('layouts.app')

@section('title', 'إشعارات المنصة')

@section('content')
    @php($nurseryNames = $nurseries->pluck('name', 'id'))

    <x-z.page-head title="إشعارات المنصة" desc="كل تنبيه وصل أي حساب في أي روضة: من استلمه، وفي أي روضة، وهل قرأه" />

    <section class="z-section">
        <div class="z-table-wrap">
            <x-z.toolbar-search placeholder="ابحث باسم المستلم أو بريده…">
                <select name="nursery" class="z-input z-input-sm" aria-label="الروضة">
                    <option value="">كل الحضانات</option>
                    <option value="none" @selected(request('nursery') === 'none')">خارج الروضات</option>
                    @foreach ($nurseries as $nursery)
                        <option value="{{ $nursery->id }}" @selected(request('nursery') == $nursery->id)>{{ $nursery->name }}</option>
                    @endforeach
                </select>
                <label class="app-toolbar-check">
                    <input type="checkbox" name="unread" value="1" @checked(request('unread'))>
                    <span>غير المقروءة فقط</span>
                </label>
                <button type="submit" class="z-btn z-btn-sm z-btn-outlined"><i class="pi pi-search"></i><span>تصفية</span></button>
            </x-z.toolbar-search>

            @if ($notifications->isEmpty())
                <x-z.empty icon="pi-bell" title="لا إشعارات مطابقة" hint="تظهر هنا التنبيهات لحظة وصولها لأي حساب" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('الروضة') }}</th>
                                <th>{{ __('المستلم') }}</th>
                                <th>{{ __('الإشعار') }}</th>
                                <th>{{ __('الحالة') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($notifications as $sent)
                                <tr @if ($sent->isUnread) class="app-row-unread" @endif>
                                    <td class="z-num"><small>{{ $sent->sentAt?->format('Y-m-d H:i') }}</small></td>
                                    <td>{{ $sent->nurseryId !== null ? ($nurseryNames[$sent->nurseryId] ?? 'روضة محذوفة') : '—' }}</td>
                                    <td>
                                        {{ $sent->recipient->name }}
                                        <small class="app-muted z-num">{{ $sent->recipient->email }}</small>
                                    </td>
                                    <td>
                                        <span class="z-attention-chip tone-{{ \App\Support\NotificationIcons::tone($sent->kind) }}">
                                            <i class="pi {{ \App\Support\NotificationIcons::for($sent->kind) }}"></i>
                                        </span>
                                        {{ $sent->text }}
                                    </td>
                                    <td>
                                        @if ($sent->isUnread)
                                            <span class="z-tag z-tag-bad">جديد</span>
                                        @else
                                            <span class="z-tag z-tag-good">مقروء</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $notifications->links() }}
            @endif
        </div>
    </section>
@endsection
