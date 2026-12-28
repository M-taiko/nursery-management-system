@extends('layouts.app')

@section('title', 'الفصول الدراسية')

@section('content')
    <x-z.page-head title="الفصول الدراسية" desc="إدارة فصول الحضانة وسعتها">
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.classrooms.create') }}"><i class="pi pi-plus"></i><span>إضافة فصل</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($classrooms->isEmpty())
                <x-z.empty icon="pi-building" title="لا توجد فصول دراسية" hint="ابدأ بإضافة فصول دراسية للحضانة">
                    <x-slot:action>
                        <a class="z-btn z-btn-sm" href="{{ route('admin.classrooms.create') }}"><i class="pi pi-plus"></i><span>إضافة فصل</span></a>
                    </x-slot:action>
                </x-z.empty>
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الفصل') }}</th>
                            <th>{{ __('المرحلة') }}</th>
                            <th class="is-num">{{ __('السعة') }}</th>
                            <th>{{ __('الأطفال المسجلون') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($classrooms as $classroom)
                            @php
                                $fill = $classroom->capacity > 0 ? min(100, round($classroom->children_count / $classroom->capacity * 100)) : 100;
                                $isFull = $classroom->children_count >= $classroom->capacity;
                            @endphp
                            <tr>
                                <td><div class="z-cell"><strong>{{ $classroom->name }}</strong></div></td>
                                <td><div class="z-cell">{{ $classroom->stage?->name ?? '—' }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $classroom->capacity }} طفل</div></td>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-occupancy">
                                            <span @class(['app-meter', 'is-full' => $isFull]) role="img" aria-label="الإشغال {{ $fill }}٪"><i style="width: {{ $fill }}%"></i></span>
                                            <span @class(['z-tag', $isFull ? 'z-tag-bad' : 'z-tag-good'])>{{ $classroom->children_count }}/{{ $classroom->capacity }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($classroom->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-minus-circle"></i>غير نشط</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.classrooms.edit', $classroom) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                        <x-z.delete :action="route('admin.classrooms.destroy', $classroom)" :name="'فصل ' . $classroom->name" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $classrooms->links() }}
            @endif
        </div>
    </section>
@endsection
