@extends('layouts.app')

@section('title', 'تقييمات أبنائي')

@section('content')
    <x-z.page-head title="تقييمات أبنائي" desc="متابعة المعلمين اليومية لمستوى الفهم والأداء">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الطفل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="child" aria-label="الطفل">
                                <option value="">{{ __('كل الأبناء') }}</option>
                                @foreach ($children as $child)
                                    <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
                </div>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($evaluations->isEmpty())
                <x-z.empty icon="pi-star" title="لا تقييمات" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('المادة') }}</th>
                            <th>{{ __('مستوى الفهم') }}</th>
                            <th class="is-num">{{ __('النسبة') }}</th>
                            <th>{{ __('الواجب') }}</th>
                            <th class="is-wrap">{{ __('ملاحظات') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($evaluations as $evaluation)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $evaluation->evaluation_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell">{{ $evaluation->child?->name }}</div></td>
                                <td><div class="z-cell">{{ $evaluation->subject?->name ?? '—' }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$evaluation->understanding_level" /></div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $evaluation->comprehension_percentage ? $evaluation->comprehension_percentage . '%' : '—' }}</div></td>
                                <td><div class="z-cell">{{ $evaluation->homework ? label($evaluation->homework === 'partial' ? 'homework_partial' : $evaluation->homework) : '—' }}</div></td>
                                <td class="is-wrap"><div class="z-cell"><small class="app-muted">{{ $evaluation->teacher_notes ? Str::limit($evaluation->teacher_notes, 50) : '—' }}</small></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $evaluations->links() }}
            @endif
        </div>
    </section>
@endsection
