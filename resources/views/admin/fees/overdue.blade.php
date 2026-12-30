@extends('layouts.app')

@section('title', 'الفواتير المتأخرة')

@section('content')
    <x-z.page-head title="الفواتير المتأخرة" desc="فاتورات تجاوزت تاريخ الاستحقاق دون سداد كامل">
        <x-slot:actions>
            @can('send notifications')
                <form method="POST" action="{{ route('admin.fees.remind') }}" class="app-inline-form">
                    @csrf
                    <button type="submit" class="z-btn"><i class="pi pi-megaphone"></i><span>إرسال تذكيرات</span></button>
                </form>
            @endcan
        </x-slot:actions>
    </x-z.page-head>

    @if ($invoices->isEmpty())
        <section class="z-section">
            <x-z.card>
                <x-z.empty icon="pi-check-circle" title="لا فواتير متأخرة" hint="كل الفواتير محصّلة أو ضمن مهلة الاستحقاق" />
            </x-z.card>
        </section>
    @else
        <section class="z-section">
            <div class="z-table-wrap">
                <div class="z-list-toolbar">
                    <div class="z-list-toolbar-filters">
                        <span class="z-tag z-tag-bad"><i class="pi pi-exclamation-triangle"></i>{{ $invoices->count() }} فاتورة متأخرة</span>
                    </div>
                </div>
                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الفاتورة') }}</th>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('ولي الأمر') }}</th>
                            <th>{{ __('الهاتف') }}</th>
                            <th class="is-num">{{ __('المتبقي') }}</th>
                            <th>{{ __('تأخرت منذ') }}</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td><div class="z-cell"><a class="z-link z-num" href="{{ route('admin.fees.show', $invoice) }}">{{ $invoice->invoice_number }}</a></div></td>
                                <td><div class="z-cell">{{ $invoice->child->name }}</div></td>
                                <td><div class="z-cell">{{ $invoice->child->parent?->name ?? '—' }}</div></td>
                                <td class="z-num" class="z-ltr-text" dir="ltr"><div class="z-cell">{{ $invoice->child->parent?->phone ?? '—' }}</div></td>
                                <td class="is-num z-num"><div class="z-cell">{{ money($invoice->remaining_amount) }}</div></td>
                                <td><div class="z-cell"><span class="z-tag z-tag-warn"><i class="pi pi-clock"></i>{{ $invoice->due_date->diffForHumans() }}</span></div></td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.fees.show', $invoice) }}" data-zad-tooltip="عرض"><i class="pi pi-eye"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
