@extends('layouts.app')

@section('title', 'فاتورة جديدة')

@section('content')
    <x-z.page-head title="فاتورة يدوية" desc="لفواتير الحالات الخاصة خارج دورة التوليد الشهري" />

    <section class="z-section">
        <x-z.card>
            <form method="POST" action="{{ route('admin.fees.store') }}" class="app-form-grid">
                @csrf

                <x-z.select label="الطفل" name="child_id" :options="$children->mapWithKeys(fn ($c) => [$c->id => $c->name . ' — ' . $c->stage?->name])->all()" placeholder="اختر الطفل" required />
                <x-z.select label="الباقة" name="fee_plan_id" :options="$feePlans->mapWithKeys(fn ($p) => [$p->id => $p->name . ' (' . money($p->amount) . ')'])->all()" placeholder="بدون باقة" />
                <x-z.field label="المبلغ" name="amount" type="number" step="0.01" min="0" :value="old('amount')" required />
                <x-z.field label="الخصم" name="discount" type="number" step="0.01" min="0" :value="old('discount', 0)" />
                <x-z.field label="تاريخ الاستحقاق" name="due_date" type="date" :value="old('due_date', now()->endOfMonth()->toDateString())" required />
                <x-z.field label="الفترة (شهر الفاتورة)" name="period" :value="old('period', now()->format('Y-m'))" hint="مثال: 2026-12" />
                <x-z.textarea label="ملاحظات" name="notes" class="app-col-span-2" />

                <div class="app-form-actions app-col-span-2">
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إنشاء الفاتورة</span></button>
                    <a class="z-btn z-btn-outlined" href="{{ route('admin.fees.index') }}"><span>إلغاء</span></a>
                </div>
            </form>
        </x-z.card>
    </section>
@endsection
