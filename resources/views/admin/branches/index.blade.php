@extends('layouts.app')

@section('title', 'الفروع')

@php($dialogId = 'branch-dlg')

@section('content')
    <x-z.page-head title="الفروع" desc="مقرات الروضة وعزل بيانات كل فرع">
        <x-slot:actions>
            @can('manage settings')
                <button type="button" class="z-btn" data-zad-dialog-open="{{ $dialogId }}"><i class="pi pi-plus"></i><span>فرع جديد</span></button>
            @endcan
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($branches->isEmpty())
                <x-z.empty icon="pi-building" title="لا فروع" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الفرع') }}</th>
                            <th>{{ __('الكود') }}</th>
                            <th>{{ __('الهاتف') }}</th>
                            <th class="is-num">{{ __('الفصول') }}</th>
                            <th class="is-num">{{ __('الأطفال') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($branches as $branch)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        {{ $branch->name }}
                                        @if ($branch->address)
                                            <small class="app-muted">{{ Str::limit($branch->address, 40) }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td class="z-num"><div class="z-cell">{{ $branch->code }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $branch->phone ?? '—' }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $branch->classrooms_count }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $branch->active_children_count }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($branch->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-minus-circle"></i>موقوف</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @can('manage settings')
                                            <form method="POST" action="{{ route('admin.branches.update', $branch) }}" class="app-inline-form">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="name" value="{{ $branch->name }}">
                                                <input type="hidden" name="code" value="{{ $branch->code }}">
                                                <input type="hidden" name="phone" value="{{ $branch->phone }}">
                                                <input type="hidden" name="address" value="{{ $branch->address }}">
                                                <input type="hidden" name="is_active" value="{{ $branch->is_active ? '0' : '1' }}">
                                                <button class="z-btn z-btn-sm z-btn-outlined" type="submit" data-zad-tooltip="{{ $branch->is_active ? 'إيقاف' : 'تنشيط' }}">
                                                    <i class="pi {{ $branch->is_active ? 'pi-pause' : 'pi-play' }}"></i>
                                                </button>
                                            </form>
                                            <x-z.delete :action="route('admin.branches.destroy', $branch)" :name="'فرع ' . $branch->name" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>

    @can('manage settings')
        <div class="z-dialog-mask" id="{{ $dialogId }}">
            <div class="z-dialog" role="dialog" aria-modal="true">
                <div class="z-dialog-head">
                    <span class="z-dialog-title">فرع جديد</span>
                    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                </div>
                <form method="POST" action="{{ route('admin.branches.store') }}">
                    @csrf
                    <div class="z-dialog-body app-form-grid">
                        <x-z.field label="اسم الفرع" name="name" :value="old('name')" required />
                        <x-z.field label="كود الفرع" name="code" :value="old('code')" placeholder="مثال: NSR" required />
                        <x-z.field label="الهاتف" name="phone" :value="old('phone')" />
                        <div class="app-col-span-2">
                            <x-z.textarea label="العنوان" name="address" :value="old('address')" />
                        </div>
                        <x-z.switch label="نشط فوراً" name="is_active" :checked="old('is_active', true)" />
                    </div>
                    <div class="z-dialog-foot">
                        <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>{{ __('إلغاء') }}</span></button>
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إنشاء الفرع</span></button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection
