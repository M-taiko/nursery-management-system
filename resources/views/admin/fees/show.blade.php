@extends('layouts.app')

@section('title', $invoice->invoice_number)

@section('content')
    <x-z.page-head title="فاتورة {{ $invoice->invoice_number }}" desc="{{ $invoice->child->name }} · استحقاق {{ $invoice->due_date->format('Y-m-d') }}">
        <x-slot:actions>
            <a class="z-btn z-btn-secondary" href="{{ route('admin.fees.print', $invoice) }}"><i class="pi pi-print"></i><span>طباعة</span></a>
            @can('manage invoices')
                <x-z.delete :action="route('admin.fees.destroy', $invoice)" :name="'الفاتورة ' . $invoice->invoice_number" :small="false" />
            @endcan
        </x-slot:actions>
    </x-z.page-head>

    <div class="app-grid app-grid-main">
        <div class="app-grid" style="align-content:start">
            {{-- Invoice lines --}}
            <x-z.card title="بنود الفاتورة" hint="الباقة + الخدمات الإضافية − الخصومات">
                <div class="z-table-wrap">
                    <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('البند') }}</th>
                                <th>{{ __('النوع') }}</th>
                                <th class="is-num">{{ __('الكمية') }}</th>
                                <th class="is-num">{{ __('المبلغ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoice->lines as $line)
                                <tr>
                                    <td>{{ $line->label }}</td>
                                    <td><span class="z-tag">{{ label($line->kind) }}</span></td>
                                    <td class="is-num z-num">{{ $line->quantity }}</td>
                                    <td class="is-num z-num" @if ($line->kind === 'discount') style="color:var(--z-good-text)" @endif>{{ money($line->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">{{ __('لا بنود') }}</td></tr>
                            @endforelse
                            <tr>
                                <td colspan="3"><b>{{ __('الإجمالي') }}</b></td>
                                <td class="is-num z-num"><b>{{ money($invoice->total) }}</b></td>
                            </tr>
                        </tbody>
                    </table>
                    </div>
                </div>
            </x-z.card>

            {{-- Payments --}}
            <x-z.card title="التحصيلات" hint="سندات القبض المرتبطة بالفاتورة">
                @if ($invoice->remaining_amount > 0 && auth()->user()->can('record payments'))
                    <x-slot:actions>
                        <button type="button" class="z-link" data-zad-dialog-open="dlg-payment"><i class="pi pi-plus"></i>تسجيل دفعة</button>
                    </x-slot:actions>
                @endif

                @forelse ($invoice->payments as $payment)
                    <div class="app-timeline-row">
                        <b class="z-num">{{ $payment->receipt_number }}</b>
                        <span class="z-num">{{ money($payment->amount) }}</span>
                        <span class="z-tag">{{ label($payment->payment_method) }}</span>
                        <span class="app-muted z-num">{{ $payment->payment_date->format('Y-m-d') }}</span>
                        <span class="app-muted">{{ $payment->receiver?->name }}</span>
                    </div>
                @empty
                    <x-z.empty icon="pi-money-bill" title="لم تُسجل دفعات" hint="سجّل الدفعة الأولى للفاتورة" />
                @endforelse

                @if ($invoice->payments->isNotEmpty())
                    <div class="app-kv" style="margin-top:1rem">
                        <dt>المحصّل</dt><dd class="z-num">{{ money($invoice->paid_amount) }}</dd>
                        <dt>المتبقي</dt><dd class="z-num" style="color:var(--z-bad-text)">{{ money($invoice->remaining_amount) }}</dd>
                        <dt>الحالة</dt><dd><x-z.status :value="$invoice->status" /></dd>
                    </div>
                @endif
            </x-z.card>
        </div>

        {{-- Summary --}}
        <div class="app-grid" style="align-content:start">
            <x-z.card title="الطفل وولي الأمر">
                <div class="app-person-cell" style="margin-bottom:.75rem">
                    <img class="app-avatar" src="{{ $invoice->child->photo_url }}" width="42" height="42" alt="{{ $invoice->child->name }}">
                    <div>
                        <a class="z-link" href="{{ route('admin.children.show', $invoice->child) }}">{{ $invoice->child->name }}</a>
                        <small class="app-muted">{{ $invoice->child->stage->name }} — {{ $invoice->child->classroom->name }}</small>
                    </div>
                </div>
                <dl class="app-kv">
                    <dt>ولي الأمر</dt><dd>{{ $invoice->child->parent->name }}</dd>
                    <dt>الهاتف</dt><dd class="z-num" dir="ltr">{{ $invoice->child->parent->phone ?? '—' }}</dd>
                    <dt>الباقة</dt><dd>{{ $invoice->feePlan?->name ?? '—' }}</dd>
                    @if ($invoice->period)
                        <dt>الفترة</dt><dd class="z-num">{{ $invoice->period }}</dd>
                    @endif
                    @if ($invoice->notes)
                        <dt>ملاحظات</dt><dd>{{ $invoice->notes }}</dd>
                    @endif
                </dl>
            </x-z.card>

            <x-z.kpi label="الإجمالي" :value="number_format((float) $invoice->total, 2)" unit="{{ tenant()->currency }}" tone="sky" icon="pi-receipt" />
            <x-z.kpi label="المحصّل" :value="number_format((float) $invoice->paid_amount, 2)" unit="{{ tenant()->currency }}" tone="emerald" icon="pi-money-bill" />
            <x-z.kpi label="المتبقي" :value="number_format((float) $invoice->remaining_amount, 2)" unit="{{ tenant()->currency }}" tone="rose" icon="pi-exclamation-triangle" />
        </div>
    </div>

    {{-- Payment dialog --}}
    <div class="z-dialog-mask" id="dlg-payment">
        <div class="z-dialog" role="dialog" aria-modal="true">
            <div class="z-dialog-head">
                <span class="z-dialog-title">تسجيل دفعة — {{ $invoice->invoice_number }}</span>
                <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
            </div>
            <form method="POST" action="{{ route('admin.fees.payment') }}">
                @csrf
                <input type="hidden" name="fee_invoice_id" value="{{ $invoice->id }}">
                <div class="z-dialog-body app-form-grid">
                    <x-z.field label="المبلغ" name="amount" type="number" step="0.01" :value="number_format((float) $invoice->remaining_amount, 2, '.', '')" required />
                    <x-z.select label="طريقة الدفع" name="payment_method" :options="['cash' => 'نقدي', 'bank_transfer' => 'تحويل بنكي', 'card' => 'بطاقة', 'online' => 'إلكتروني']" selected="cash" required />
                    <x-z.field label="تاريخ الدفع" name="payment_date" type="date" :value="now()->toDateString()" required />
                    <x-z.field label="مرجع" name="reference" hint="رقم الشيك / التحويل إن وجد" />
                    <x-z.textarea label="ملاحظات" name="notes" class="app-col-span-2" />
                </div>
                <div class="z-dialog-foot">
                    <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>تسجيل الدفعة</span></button>
                </div>
            </form>
        </div>
    </div>
@endsection
