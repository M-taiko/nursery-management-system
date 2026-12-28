@extends('layouts.app')

@section('title', 'أدوية الأطفال')

@php($dialogId = 'med-dlg')

@section('content')
    <x-z.page-head title="أدوية الأطفال" desc="الجرعات والمواعيد التي يجب إعطاؤها داخل الروضة">
        <x-slot:actions>
            @can('manage medications')
                <button type="button" class="z-btn" data-zad-dialog-open="{{ $dialogId }}"><i class="pi pi-plus"></i><span>دواء جديد</span></button>
            @endcan
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الطفل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="child_id" aria-label="الطفل">
                                <option value="">{{ __('كل الأطفال') }}</option>
                                @foreach ($children as $child)
                                    <option value="{{ $child->id }}" @selected((string) $child->id === request('child_id'))>{{ $child->name }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <label class="z-check">
                        <input type="checkbox" name="active_only" value="1" @checked(request('active_only'))>
                        <span>النشط فقط</span>
                    </label>
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $medications->total() }}</span>
                </div>
            </form>

            @if ($medications->isEmpty())
                <x-z.empty icon="pi-pill" title="لا أدوية" hint="لم يُضف أي دواء بعد" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الدواء') }}</th>
                            <th>{{ __('الجرعة') }}</th>
                            <th>{{ __('المواعيد') }}</th>
                            <th>{{ __('الفترة') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th>{{ __('تعليمات') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($medications as $medication)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $medication->child?->initials }}</span>
                                            <div>
                                                <span>{{ $medication->child?->name }}</span>
                                                <small class="app-muted">{{ $medication->child?->classroom?->name }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="z-cell">{{ $medication->name }}</div></td>
                                <td><div class="z-cell">{{ $medication->dose }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $medication->times }}</div></td>
                                <td class="z-num"><div class="z-cell"><span class="z-ltr-text" dir="ltr">{{ $medication->start_date->format('Y-m-d') }} → {{ $medication->end_date?->format('Y-m-d') ?? 'مستمر' }}</span></div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($medication->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-pause-circle"></i>موقوف</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $medication->instructions ? Str::limit($medication->instructions, 60) : '—' }}</small></div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @can('manage medications')
                                            <form method="POST" action="{{ route('admin.medications.update', $medication) }}" class="app-inline-form">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="is_active" value="{{ $medication->is_active ? '0' : '1' }}">
                                                <button class="z-btn z-btn-sm z-btn-outlined" type="submit" data-zad-tooltip="{{ $medication->is_active ? 'إيقاف' : 'تنشيط' }}">
                                                    <i class="pi {{ $medication->is_active ? 'pi-pause' : 'pi-play' }}"></i>
                                                </button>
                                            </form>
                                            <x-z.delete :action="route('admin.medications.destroy', $medication)" :name="'دواء ' . $medication->name" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $medications->links() }}
            @endif
        </div>
    </section>

    @can('manage medications')
        <div class="z-dialog-mask" id="{{ $dialogId }}">
            <div class="z-dialog" role="dialog" aria-modal="true">
                <div class="z-dialog-head">
                    <span class="z-dialog-title">إضافة دواء</span>
                    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                </div>
                <form method="POST" action="{{ route('admin.medications.store') }}">
                    @csrf
                    <div class="z-dialog-body app-form-grid">
                        <x-z.select label="الطفل" name="child_id" :options="$children->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('child_id')" required />
                        <x-z.field label="اسم الدواء" name="name" :value="old('name')" required />
                        <x-z.field label="الجرعة" name="dose" :value="old('dose')" placeholder="مثال: 5 مل" required />
                        <x-z.field label="مواعيد الإعطاء" name="times" :value="old('times')" placeholder="مثال: 9:00 و 15:00" required />
                        <x-z.field label="من تاريخ" name="start_date" type="date" :value="old('start_date', now()->toDateString())" required />
                        <x-z.field label="إلى تاريخ (اختياري)" name="end_date" type="date" :value="old('end_date')" />
                        <div class="app-col-span-2">
                            <x-z.textarea label="تعليمات" name="instructions" :value="old('instructions')" placeholder="يُعطى بعد الأكل…" />
                        </div>
                        <x-z.switch label="نشط فوراً" name="is_active" :checked="old('is_active', true)" />
                    </div>
                    <div class="z-dialog-foot">
                        <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>{{ __('إلغاء') }}</span></button>
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إضافة الدواء</span></button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection
