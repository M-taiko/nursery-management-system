@extends('layouts.app')

@section('title', 'الأطفال')

@section('content')
    <x-z.page-head title="الأطفال" desc="ملفات الأطفال المسجلين في {{ current_branch()?->name ?? tenant()?->name }}">
        @can('manage children')
            <x-slot:actions>
                <a class="z-btn" href="{{ route('admin.children.create') }}"><i class="pi pi-plus"></i><span>إضافة طفل</span></a>
                <a class="z-btn z-btn-outlined" href="{{ route('admin.children.import') }}"><i class="pi pi-upload"></i><span>استيراد من Excel</span></a>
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
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم الطفل أو الرقم القومي…">
                    </div>
                </div>
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">المرحلة</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="stage_id" aria-label="المرحلة">
                                <option value="">{{ __('جميع المراحل') }}</option>
                                @foreach ($stages as $stage)
                                    <option value="{{ $stage->id }}" @selected(request('stage_id') == $stage->id)>{{ $stage->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الفصل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="classroom_id" aria-label="الفصل">
                                <option value="">{{ __('جميع الفصول') }}</option>
                                @foreach ($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}" @selected(request('classroom_id') == $classroom->id)>{{ $classroom->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الحالة</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="status" aria-label="الحالة">
                                <option value="">{{ __('كل الحالات') }}</option>
                                @foreach (['active' => 'نشط', 'inactive' => 'غير نشط', 'graduated' => 'متخرج', 'withdrawn' => 'منسحب'] as $value => $optionLabel)
                                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    @if (request()->hasAny(['search', 'stage_id', 'classroom_id', 'status']))
                        <a class="z-btn z-btn-sm z-btn-text" href="{{ route('admin.children.index') }}"><i class="pi pi-times"></i><span>مسح</span></a>
                    @endif
                    <span class="z-badge">{{ $children->total() }}</span>
                </div>
            </form>

            @if ($children->isEmpty())
                @php($mayManage = auth()->user()->can('manage children'))
                <x-z.empty icon="pi-users" title="لا يوجد أطفال" :hint="$mayManage ? 'أضف أول طفل أو غيّر معايير التصفية' : 'غيّر معايير التصفية'">
                    @if ($mayManage)
                        <x-slot:action>
                            <a class="z-btn z-btn-sm" href="{{ route('admin.children.create') }}"><i class="pi pi-plus"></i><span>إضافة طفل</span></a>
                        </x-slot:action>
                    @endcan
                </x-z.empty>
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('العمر') }}</th>
                            <th>{{ __('المرحلة / الفصل') }}</th>
                            <th>{{ __('ولي الأمر') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($children as $child)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <img class="app-avatar app-avatar-sm" src="{{ $child->photo_url }}" width="32" height="32" alt="{{ $child->name }}">
                                            <div>
                                                <a class="z-link" href="{{ route('admin.children.show', $child) }}">{{ $child->name }}</a>
                                                @if ($child->pickup_code)
                                                    <small class="app-muted">بطاقة: <span class="z-num">{{ $child->pickup_code }}</span></small>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="z-cell">{{ $child->age_label }}</div></td>
                                <td class="is-wrap">
                                    <div class="z-cell">
                                        {{ $child->stage->name }}
                                        <small class="app-muted">{{ $child->classroom->name }}</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        {{ $child->parent?->name ?? '—' }}
                                        @if ($child->parent?->phone)
                                            <small class="app-muted z-num" class="z-ltr-text" dir="ltr">{{ $child->parent->phone }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td><div class="z-cell"><x-z.status :value="$child->status" /></div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.children.qr-card', $child) }}" data-zad-tooltip="بطاقة QR"><i class="pi pi-qrcode"></i></a>
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.children.show', $child) }}" data-zad-tooltip="عرض"><i class="pi pi-eye"></i></a>
                                        @can('manage children')
                                            <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.children.edit', $child) }}" data-zad-tooltip="تعديل"><i class="pi pi-pencil"></i></a>
                                            <x-z.delete :action="route('admin.children.destroy', $child)" :name="$child->name" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $children->links() }}
            @endif
        </div>
    </section>
@endsection
