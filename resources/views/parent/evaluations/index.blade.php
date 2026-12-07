@extends('layouts.app')

@section('title', 'تقييمات أبنائي')

@section('content')
    <x-z.page-head title="تقييمات أبنائي" desc="متابعة المعلمين اليومية لمستوى الفهم والأداء">
        <x-slot:actions>
            <form method="GET" class="z-toolbar" style="margin:0">
                <select class="z-input z-input-sm" name="child" aria-label="الطفل">
                    <option value="">{{ __('كل الأبناء') }}</option>
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                    @endforeach
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($evaluations->isEmpty())
                <x-z.empty icon="pi-star" title="لا تقييمات" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('الطفل') }}</th>
                                <th>{{ __('المادة') }}</th>
                                <th>{{ __('مستوى الفهم') }}</th>
                                <th class="is-num">{{ __('النسبة') }}</th>
                                <th>{{ __('الواجب') }}</th>
                                <th>{{ __('ملاحظات') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($evaluations as $evaluation)
                                <tr>
                                    <td class="z-num">{{ $evaluation->evaluation_date->format('Y-m-d') }}</td>
                                    <td>{{ $evaluation->child?->name }}</td>
                                    <td>{{ $evaluation->subject?->name ?? '—' }}</td>
                                    <td><x-z.status :value="$evaluation->understanding_level" /></td>
                                    <td class="is-num z-num">{{ $evaluation->comprehension_percentage ? $evaluation->comprehension_percentage . '%' : '—' }}</td>
                                    <td>{{ $evaluation->homework ? label($evaluation->homework) : '—' }}</td>
                                    <td><small class="app-muted">{{ $evaluation->teacher_notes ? Str::limit($evaluation->teacher_notes, 50) : '—' }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $evaluations->links() }}
            @endif
        </div>
    </section>
@endsection
