@extends('layouts.app')

@section('title', 'المصروفات')

@section('content')
    <x-z.page-head title="المصروفات" desc="مصروفات {{ current_branch()?->name ?? 'كل الفروع' }} — يُسجل مع كل مصروف سند صرف">
        @can('manage expenses')
        <x-slot:actions>
            <a class="z-btn" href="{{ route('admin.expenses.create') }}"><i class="pi pi-plus"></i><span>مصروف جديد</span></a>
        </x-slot:actions>
        @endcan
    </x-z.page-head>

    <section class="z-section">
        <div><h2>{{ __('إجمالي الفترة المعروضة') }}</h2></div>
        <div class="z-kpi-grid">
            <x-z.kpi label="إجمالي المصروفات" :value="number_format((float) $total, 2)" :unit="tenant()->currency" tone="rose" icon="pi-money-bill" />
        </div>
    </section>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">البند</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="category" aria-label="البند">
                                <option value="">{{ __('كل البنود') }}</option>
                                @foreach (['rent', 'utilities', 'salaries', 'supplies', 'maintenance', 'marketing', 'transport', 'other'] as $category)
                                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ label($category) }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">من</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="from" value="{{ request('from') }}" aria-label="من">
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">إلى</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="to" value="{{ request('to') }}" aria-label="إلى">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $expenses->total() }}</span>
                </div>
            </form>

            @if ($expenses->isEmpty())
                <x-z.empty icon="pi-money-bill" title="لا مصروفات" hint="سجّل أول مصروف للفترة" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الرقم') }}</th>
                            <th>{{ __('التاريخ') }}</th>
                            <th>{{ __('البند') }}</th>
                            <th>{{ __('الجهة') }}</th>
                            <th class="is-num">{{ __('المبلغ') }}</th>
                            <th>{{ __('الطريقة') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($expenses as $expense)
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $expense->number }}</div></td>
                                <td class="z-num"><div class="z-cell">{{ $expense->expense_date->format('Y-m-d') }}</div></td>
                                <td><div class="z-cell"><span class="z-tag">{{ label($expense->category) }}</span></div></td>
                                <td><div class="z-cell">{{ $expense->paid_to ?? '—' }}@if ($expense->description)<small class="app-muted">{{ $expense->description }}</small>@endif</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($expense->amount) }}</div></td>
                                <td><div class="z-cell">{{ label($expense->payment_method) }}</div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @can('manage expenses')
                                            <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.expenses.edit', $expense) }}" data-zad-tooltip="تعديل"><i class="pi pi-pencil"></i></a>
                                            <x-z.delete :action="route('admin.expenses.destroy', $expense)" :name="'المصروف ' . $expense->number" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $expenses->links() }}
            @endif
        </div>
    </section>
@endsection
