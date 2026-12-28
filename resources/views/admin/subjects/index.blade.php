@extends('layouts.app')

@section('title', 'المواد الدراسية')

@section('content')
    <x-z.page-head title="المواد الدراسية" desc="إدارة المواد والأنشطة الدراسية">
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.subjects.create') }}"><i class="pi pi-plus"></i><span>إضافة مادة</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($subjects->isEmpty())
                <x-z.empty icon="pi-book" title="لا توجد مواد دراسية" hint="ابدأ بإضافة المواد والأنشطة الدراسية">
                    <x-slot:action>
                        <a class="z-btn z-btn-sm" href="{{ route('admin.subjects.create') }}"><i class="pi pi-plus"></i><span>إضافة مادة</span></a>
                    </x-slot:action>
                </x-z.empty>
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('المادة') }}</th>
                            <th class="is-wrap">{{ __('الوصف') }}</th>
                            <th class="is-num">{{ __('المراحل') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($subjects as $subject)
                            <tr>
                                <td><div class="z-cell"><strong>{{ $subject->name }}</strong></div></td>
                                <td class="app-muted is-wrap"><div class="z-cell">{{ Str::limit($subject->description ?? '—', 60) }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $subject->stages_count }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($subject->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-minus-circle"></i>غير نشط</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.subjects.edit', $subject) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                        <x-z.delete :action="route('admin.subjects.destroy', $subject)" :name="'مادة ' . $subject->name" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $subjects->links() }}
            @endif
        </div>
    </section>
@endsection
