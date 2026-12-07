@extends('layouts.app')

@section('title', 'إعدادات الروضة')

@section('content')
    <x-z.page-head title="إعدادات الروضة" desc="البيانات الأساسية واللغة والعملة وخصم الأشقاء" />

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="بيانات الروضة">
                <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="app-form-grid">
                    @csrf
                    @method('PUT')

                    <x-z.field label="اسم الروضة" name="name" :value="old('name', $tenant->name)" required />
                    <x-z.select label="اللغة الافتراضية" name="locale" :options="['ar' => 'العربية', 'en' => 'English']" :selected="old('locale', $tenant->locale)" required />
                    <x-z.field label="رمز العملة" name="currency" :value="old('currency', $tenant->currency)" hint="3 أحرف مثل EGP أو SAR" required />
                    <x-z.field label="خصم الأشقاء %" name="sibling_discount_percent" type="number" step="0.01" min="0" max="100" :value="old('sibling_discount_percent', $tenant->sibling_discount_percent)" hint="يُطبَّق على الطفل الأصغر عند توليد الفواتير" />
                    <x-z.field label="الهاتف" name="phone" :value="old('phone', $tenant->phone)" icon="pi-phone" />
                    <x-z.field label="البريد الإلكتروني" name="email" type="email" :value="old('email', $tenant->email)" />
                    <div class="app-col-span-2">
                        <x-z.textarea label="العنوان" name="address" :value="old('address', $tenant->address)" />
                    </div>

                    <div class="app-col-span-2">
                        <div class="app-kv"><span>الشعار الحالي</span>
                            @if ($tenant->logo_url)
                                <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" style="height:40px;border-radius:8px">
                            @else
                                <small class="app-muted">لا شعار</small>
                            @endif
                        </div>
                        <div class="app-kv"><span>شعار جديد</span>
                            <input class="z-input" type="file" name="logo" accept="image/png,image/jpeg,image/svg+xml,image/webp" aria-label="الشعار">
                        </div>
                        <small class="app-field-hint">PNG أو JPG أو SVG بحد أقصى 2 ميجابايت — يظهر في الفواتير المطبوعة والشريط العلوي</small>
                    </div>

                    <div class="app-form-actions app-col-span-2">
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ الإعدادات</span></button>
                    </div>
                </form>
            </x-z.card>

            <x-z.card title="ملخص الحساب" hint="بيانات لا تتغير من هنا">
                <div class="app-kv"><span>المعرّف (slug)</span><span class="z-num">{{ $tenant->slug }}</span></div>
                <div class="app-kv"><span>عدد الفروع</span><span class="z-num">{{ $tenant->activeBranches()->count() }}</span></div>
                <div class="app-kv"><span>حالة الحساب</span>
                    @if ($tenant->is_active)
                        <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                    @else
                        <span class="z-tag z-tag-bad"><i class="pi pi-ban"></i>موقوف</span>
                    @endif
                </div>
                <a class="z-btn z-btn-outlined" href="{{ route('admin.branches.index') }}"><i class="pi pi-building"></i><span>إدارة الفروع</span></a>
            </x-z.card>
        </div>
    </section>
@endsection
