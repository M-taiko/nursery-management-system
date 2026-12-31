@extends('layouts.app')

@section('title', 'المهارات')

@section('content')
    <x-z.page-head title="المهارات" desc="قائمة المهارات التي تُقيَّم للأطفال حسب المجال">
        @can('manage skills')
            <x-slot:actions>
                <a class="z-btn" href="{{ route('admin.skills.create') }}"><i class="pi pi-plus"></i><span>مهارة جديدة</span></a>
            </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-search">
                    <div class="z-field">
                        <i class="pi pi-search"></i>
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم المهارة…">
                    </div>
                </div>
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">المجال</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="area" aria-label="المجال">
                                <option value="">{{ __('كل المجالات') }}</option>
                                @foreach (['educational', 'social', 'behavioral', 'physical', 'language'] as $area)
                                    <option value="{{ $area }}" @selected(request('area') === $area)>{{ label($area) }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">المرحلة</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="stage_id" aria-label="المرحلة">
                                <option value="">{{ __('كل المراحل') }}</option>
                                @foreach ($stages as $stage)
                                    <option value="{{ $stage->id }}" @selected((string) $stage->id === request('stage_id'))>{{ $stage->name }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $skills->total() }}</span>
                </div>
            </form>

            @if ($skills->isEmpty())
                <x-z.empty icon="pi-star" title="لا مهارات" hint="أضف أول مهارة" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('المهارة') }}</th>
                            <th>{{ __('المجال') }}</th>
                            <th>{{ __('المرحلة') }}</th>
                            <th class="is-num">{{ __('التقييمات') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($skills as $skill)
                            <tr>
                                <td><div class="z-cell">{{ $skill->name }}</div></td>
                                <td><div class="z-cell"><span class="z-tag z-tag-info">{{ label($skill->area) }}</span></div></td>
                                <td><div class="z-cell">{{ $skill->stage?->name ?? 'كل المراحل' }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ $skill->assessments_count }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($skill->is_active)
                                            <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشطة</span>
                                        @else
                                            <span class="z-tag"><i class="pi pi-minus-circle"></i>موقوفة</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @can('manage skills')
                                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('admin.skills.edit', $skill) }}" data-zad-tooltip="{{ __('تعديل') }}"><i class="pi pi-pen-to-square"></i></a>
                                        <x-z.delete :action="route('admin.skills.destroy', $skill)" :name="'مهارة ' . $skill->name" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $skills->links() }}
            @endif
        </div>
    </section>
@endsection
