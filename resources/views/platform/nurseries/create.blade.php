@extends('layouts.app')

@section('title', 'حضانة جديدة')

@section('content')
    <x-z.page-head title="حضانة جديدة" desc="تنشئ الروضة بمقر واحد، وبريدها هو بريد حساب مديرها الذي يدخل به ويضيف فريقه" />

    <form method="POST" action="{{ route('platform.nurseries.store') }}">
        @csrf

        <div class="app-grid app-grid-2">
            <x-z.card title="الروضة">
                <div class="app-form-grid">
                    <x-z.field class="app-col-span-2" label="اسم الروضة" name="nursery_name" :value="old('nursery_name')" placeholder="مثال: روضة الحق" required />
                    <x-z.field class="app-col-span-2" label="هاتف الروضة" name="phone" :value="old('phone')" />
                    <x-z.field class="app-col-span-2" label="اسم المقر الأول" name="branch_name" :value="old('branch_name', 'المقر الرئيسي')" required />
                </div>
            </x-z.card>

            <x-z.card title="المدير">
                <div class="app-form-grid">
                    <x-z.field class="app-col-span-2" label="بريد المدير" name="email" type="email" :value="old('email', request('email'))" autocomplete="email" required hint="يصبح بريد الروضة. إن كان لحساب موجود وليس داخل روضة، يُعتمد هو المدير" />
                    <x-z.field label="كلمة المرور" name="password" type="password" :value="old('password')" autocomplete="new-password" hint="لحساب جديد فقط" />
                    <x-z.field label="تأكيد كلمة المرور" name="password_confirmation" type="password" autocomplete="new-password" />
                </div>
            </x-z.card>
        </div>

        <div class="app-form-actions" style="margin-top:1.25rem">
            <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إنشاء الحضانة</span></button>
            <a class="z-btn z-btn-outlined" href="{{ route('platform.nurseries.index') }}"><span>إلغاء</span></a>
        </div>
    </form>
@endsection
