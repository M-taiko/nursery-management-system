@extends('layouts.app')

@section('title', 'تسجيل حادث')

@section('content')
    <x-z.page-head title="تسجيل حادث" desc="يُشعَر ولي الأمر تلقائياً عند تحديد خيار الإشعار" />

    <section class="z-section">
        <x-z.card>
            <form method="POST" action="{{ route('admin.incidents.store') }}" class="app-form-grid">
                @csrf

                <x-z.select label="الطفل" name="child_id" :options="$children->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('child_id')" required />
                <x-z.field label="تاريخ الحادث" name="incident_date" type="date" :value="old('incident_date', now()->toDateString())" required />
                <x-z.select label="نوع الحادث" name="type" :options="['injury' => 'إصابة', 'illness' => 'وعكة صحية', 'accident' => 'حادث']" :selected="old('type', 'injury')" required />
                <x-z.select label="درجة الخطورة" name="severity" :options="['minor' => 'بسيطة', 'moderate' => 'متوسطة', 'severe' => 'شديدة']" :selected="old('severity', 'minor')" required />
                <x-z.field label="المكان" name="location" :value="old('location')" placeholder="الفناء، الفصل…" />
                <div class="app-col-span-2">
                    <x-z.textarea label="وصف الحادث" name="description" :value="old('description')" required />
                </div>
                <div class="app-col-span-2">
                    <x-z.textarea label="الإجراء المتخذ" name="action_taken" :value="old('action_taken')" />
                </div>
                <x-z.switch label="إشعار ولي الأمر" name="parent_notified" :checked="old('parent_notified', true)" />

                <div class="app-form-actions app-col-span-2">
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>تسجيل الحادث</span></button>
                    <a class="z-btn z-btn-outlined" href="{{ route('admin.incidents.index') }}"><span>إلغاء</span></a>
                </div>
            </form>
        </x-z.card>
    </section>
@endsection
