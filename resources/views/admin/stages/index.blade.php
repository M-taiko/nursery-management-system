@extends('layouts.app')

@section('title', 'المراحل الدراسية')

@section('content')
    <x-z.page-head title="المراحل الدراسية" desc="إدارة المراحل العمرية في الحضانة">
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.stages.create') }}"><i class="pi pi-plus"></i><span>إضافة مرحلة</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($stages->isEmpty())
                <x-z.empty icon="pi-objects-column" title="لا توجد مراحل دراسية" hint="ابدأ بإضافة مراحل دراسية للحضانة">
                    <x-slot:action>
                        <a class="z-btn z-btn-sm" href="{{ route('admin.stages.create') }}"><i class="pi pi-plus"></i><span>إضافة مرحلة</span></a>
                    </x-slot:action>
                </x-z.empty>
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('المرحلة') }}</th>
                            <th>{{ __('الفئة العمرية') }}</th>
                            <th class="is-num">{{ __('الرسوم الشهرية') }}</th>
                            <th class="is-num">{{ __('الفصول') }}</th>
                            <th class="is-num">{{ __('الأطفال') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stages as $stage)
                            <tr>
                                <td><div class="z-cell"><strong>{{ $stage->name }}</strong></div></td>
                                <td><div class="z-cell"><span class="z-tag z-tag-info">{{ $stage->age_from }} - {{ $stage->age_to }} سنة</span></div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ number_format($stage->monthly_fee, 2) }} ج.م</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $stage->classrooms_count }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $stage->children_count }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($stage->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-minus-circle"></i>غير نشط</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.stages.edit', $stage) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                        <x-z.delete :action="route('admin.stages.destroy', $stage)" :name="'مرحلة ' . $stage->name" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $stages->links() }}
            @endif
        </div>
    </section>
@endsection
