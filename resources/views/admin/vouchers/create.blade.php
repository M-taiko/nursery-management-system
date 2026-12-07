@extends('layouts.app')

@section('title', 'سند جديد')

@section('content')
    <x-z.page-head title="سند جديد" desc="سند قبض أو صرف يدوي (فواتير التحصيل تولّد سنداتها تلقائياً)" />

    <section class="z-section">
        <x-z.card>
            <form method="POST" action="{{ route('admin.vouchers.store') }}" class="app-form-grid">
                @csrf

                <x-z.select label="نوع السند" name="type" :options="['receipt' => 'قبض', 'payment' => 'صرف']" selected="receipt" required />
                <x-z.field label="المبلغ" name="amount" type="number" step="0.01" min="0" :value="old('amount')" required />
                <x-z.field label="الطرف" name="party_name" :value="old('party_name')" placeholder="اسم الجهة أو الشخص" required />
                <x-z.field label="التاريخ" name="voucher_date" type="date" :value="old('voucher_date', now()->toDateString())" required />
                <x-z.select label="طريقة الدفع" name="payment_method" :options="['cash' => 'نقدي', 'bank_transfer' => 'تحويل بنكي', 'card' => 'بطاقة', 'online' => 'إلكتروني']" selected="cash" required />
                <x-z.select label="مرتبط بفاتورة (اختياري)" name="fee_invoice_id" :options="$invoices->mapWithKeys(fn ($i) => [$i->id => $i->invoice_number . ' — ' . $i->child->name . ' (' . money($i->remaining_amount) . ')'])->all()" placeholder="بدون" />
                <x-z.field label="مرجع" name="reference" :value="old('reference')" />
                <x-z.textarea label="الوصف" name="description" :value="old('description')" />

                <div class="app-form-actions app-col-span-2">
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>تسجيل السند</span></button>
                    <a class="z-btn z-btn-outlined" href="{{ route('admin.vouchers.index') }}"><span>إلغاء</span></a>
                </div>
            </form>
        </x-z.card>
    </section>
@endsection
