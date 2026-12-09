@extends('layouts.app')

@section('title', 'تعديل ' . $tenant->name)

@section('content')
    <x-z.page-head title="تعديل {{ $tenant->name }}" desc="اسم الروضة وشعارها كما يظهران في قائمة فريقها وفواتيرها. المدير يُعيَّن من صفحة الفريق" />

    <form method="POST" action="{{ route('platform.nurseries.update', $tenant) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="app-grid app-grid-2">
            <x-z.card title="الروضة">
                <div class="app-form-grid">
                    <x-z.field class="app-col-span-2" label="اسم الروضة" name="nursery_name" :value="old('nursery_name', $tenant->name)" required />
                    <x-z.field class="app-col-span-2" label="هاتف الروضة" name="phone" :value="old('phone', $tenant->phone)" />
                </div>
            </x-z.card>

            <x-z.card title="الشعار">
                <div class="app-form-grid">
                    <div class="app-col-span-2 app-field">
                        <span class="app-field-label">الشعار الحالي</span>
                        <img class="app-avatar" src="{{ $tenant->logo_url ?? asset('images/logo.jpg') }}" alt="شعار {{ $tenant->name }}" width="64" height="64" style="width:4rem;height:4rem">
                    </div>
                    <x-z.file class="app-col-span-2" label="شعار جديد" name="logo" accept="image/png,image/jpeg,image/svg+xml,image/webp" hint="اتركه فارغاً للاحتفاظ بالشعار الحالي" />
                </div>
            </x-z.card>
        </div>

        <div class="app-form-actions" style="margin-top:1.25rem">
            <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ التعديلات</span></button>
            <a class="z-btn z-btn-outlined" href="{{ route('platform.nurseries.show', $tenant) }}"><span>إلغاء</span></a>
        </div>
    </form>
@endsection
