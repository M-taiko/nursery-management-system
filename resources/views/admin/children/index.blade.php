@extends('layouts.app')

@section('title', 'الأطفال')

@section('content')
    <x-z.page-head title="الأطفال" desc="ملفات الأطفال المسجلين في {{ current_branch()?->name ?? tenant()?->name }}">
        @can('manage children')
            <x-slot:actions>
                <a class="z-btn" href="{{ route('admin.children.create') }}"><i class="pi pi-plus"></i><span>إضافة طفل</span></a>
            </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-toolbar">
                <div class="z-field">
                    <i class="pi pi-search"></i>
                    <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم الطفل أو الرقم القومي…">
                </div>
                <select class="z-input z-input-sm" name="stage_id" aria-label="المرحلة">
                    <option value="">{{ __('جميع المراحل') }}</option>
                    @foreach ($stages as $stage)
                        <option value="{{ $stage->id }}" @selected(request('stage_id') == $stage->id)>{{ $stage->name }}</option>
                    @endforeach
                </select>
                <select class="z-input z-input-sm" name="classroom_id" aria-label="الفصل">
                    <option value="">{{ __('جميع الفصول') }}</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected(request('classroom_id') == $classroom->id)>{{ $classroom->name }}</option>
                    @endforeach
                </select>
                <select class="z-input z-input-sm" name="status" aria-label="الحالة">
                    <option value="">{{ __('كل الحالات') }}</option>
                    @foreach (['active' => 'نشط', 'inactive' => 'غير نشط', 'graduated' => 'متخرج', 'withdrawn' => 'منسحب'] as $value => $optionLabel)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                @if (request()->hasAny(['search', 'stage_id', 'classroom_id', 'status']))
                    <a class="z-btn z-btn-sm z-btn-text" href="{{ route('admin.children.index') }}"><i class="pi pi-times"></i><span>مسح</span></a>
                @endif
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $children->total() }}</span>
            </form>

            @if ($children->isEmpty())
                <x-z.empty icon="pi-users" title="لا يوجد أطفال" hint="@can('manage children')أضف أول طفل أو غيّر معايير التصفية@elseغيّر معايير التصفية@endcan">
                    @can('manage children')
                        <x-slot:action>
                            <a class="z-btn z-btn-sm" href="{{ route('admin.children.create') }}"><i class="pi pi-plus"></i><span>إضافة طفل</span></a>
                        </x-slot:action>
                    @endcan
                </x-z.empty>
            @else
                <div class="z-table-scroll">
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
                                        <div class="app-person-cell">
                                            <img class="app-avatar app-avatar-sm" src="{{ $child->photo_url }}" width="32" height="32" alt="{{ $child->name }}">
                                            <div>
                                                <a class="z-link" href="{{ route('admin.children.show', $child) }}">{{ $child->name }}</a>
                                                @if ($child->pickup_code)
                                                    <small class="app-muted">بطاقة: <span class="z-num">{{ $child->pickup_code }}</span></small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $child->age_label }}</td>
                                    <td>
                                        {{ $child->stage->name }}
                                        <small class="app-muted">{{ $child->classroom->name }}</small>
                                    </td>
                                    <td>
                                        {{ $child->parent->name }}
                                        @if ($child->parent->phone)
                                            <small class="app-muted z-num" dir="ltr">{{ $child->parent->phone }}</small>
                                        @endif
                                    </td>
                                    <td><x-z.status :value="$child->status" /></td>
                                    <td class="is-actions">
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.children.qr-card', $child) }}" data-zad-tooltip="بطاقة QR"><i class="pi pi-qrcode"></i></a>
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.children.show', $child) }}" data-zad-tooltip="عرض"><i class="pi pi-eye"></i></a>
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.children.edit', $child) }}" data-zad-tooltip="تعديل"><i class="pi pi-pencil"></i></a>
                                        @can('manage children')
                                            <x-z.delete :action="route('admin.children.destroy', $child)" :name="$child->name" />
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $children->links() }}
            @endif
        </div>
    </section>
@endsection
