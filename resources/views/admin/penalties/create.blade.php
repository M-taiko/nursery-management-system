@extends('layouts.app')

@section('title', 'خصم جديد')

@section('content')
    <x-z.page-head title="تسجيل خصم" desc="يُرحّل تلقائياً إلى مسير رواتب الشهر" />

    <section class="z-section">
        <x-z.card>
            <form method="POST" action="{{ route('admin.penalties.store') }}" class="app-form-grid">
                @csrf

                <x-z.select label="الموظف" name="user_id" :options="$staff->mapWithKeys(fn ($m) => [$m->id => $m->name])->all()" :selected="old('user_id')" required />
                <x-z.field label="المبلغ" name="amount" type="number" step="0.01" min="0.01" :value="old('amount')" required />
                <x-z.field label="تاريخ الخصم" name="penalty_date" type="date" :value="old('penalty_date', now()->toDateString())" required />
                <x-z.field label="السبب" name="reason" :value="old('reason')" required />
                <div class="app-col-span-2">
                    <x-z.textarea label="ملاحظات" name="notes" :value="old('notes')" />
                </div>

                <div class="app-form-actions app-col-span-2">
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>تسجيل الخصم</span></button>
                    <a class="z-btn z-btn-outlined" href="{{ route('admin.penalties.index') }}"><span>إلغاء</span></a>
                </div>
            </form>
        </x-z.card>
    </section>
@endsection
