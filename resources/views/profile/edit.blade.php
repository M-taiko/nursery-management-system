@extends('layouts.app')

@section('title', 'الملف الشخصي')

@section('content')
    <x-z.page-head title="الملف الشخصي" desc="بياناتك الشخصية وإعدادات الحساب وكلمة المرور" />

    @if (session('status') === 'profile-updated')
        <div hidden data-flash="تم تحديث بياناتك بنجاح" data-flash-severity="success" data-flash-summary="تم"></div>
    @endif
    @if (session('status') === 'password-updated')
        <div hidden data-flash="تم تغيير كلمة المرور بنجاح" data-flash-severity="success" data-flash-summary="تم"></div>
    @endif

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="المعلومات الشخصية" hint="الاسم والبريد والهاتف">
                <div class="app-kv" style="margin-bottom:12px">
                    <span>{{ __('الصورة الحالية') }}</span>
                    <span class="app-avatar" style="width:3.5rem;height:3.5rem;font-size:1.25rem">{{ $user->initials }}</span>
                </div>

                @if ($user->hasRole('Parent'))
                    <div class="app-kv"><span>{{ __('profile.name') }}</span><span>{{ $user->name }}</span></div>
                    <div class="app-kv"><span>{{ __('profile.phone') }}</span><span class="z-num" dir="ltr">{{ $user->phone ?? '—' }}</span></div>
                    <div class="app-kv"><span>{{ __('profile.email') }}</span><span dir="ltr">{{ $user->email ?? '—' }}</span></div>
                    <p class="z-field-hint">{{ __('profile.read_only') }}</p>
                @else
                <form method="POST" action="{{ route('profile.update') }}" class="app-form-grid">
                    @csrf
                    @method('PATCH')

                    <x-z.field label="الاسم الكامل" name="name" :value="old('name', $user->name)" required />
                    <x-z.field label="البريد الإلكتروني (اختياري)" name="email" type="email" :value="old('email', $user->email)" />
                    <x-z.field label="رقم الهاتف" name="phone" :value="old('phone', $user->phone)" icon="pi-phone" />
                    <div>
                        <x-z.field label="المسمى الوظيفي" name="job_title_display" :value="$user->job_title" disabled />
                        <small class="z-field-hint">يُدار من فريق العمل بواسطة الإدارة</small>
                    </div>

                    <div class="app-form-actions app-col-span-2">
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ البيانات</span></button>
                    </div>
                </form>
                @endif
            </x-z.card>

            <x-z.card title="تغيير كلمة المرور" hint="كلمة مرور قوية لحماية حسابك">
                <form method="POST" action="{{ route('password.update') }}" class="app-form-grid">
                    @csrf
                    @method('PUT')

                    <x-z.field label="كلمة المرور الحالية" name="current_password" type="password" required autocomplete="current-password" :error="$errors->updatePassword->first('current_password')" />
                    <x-z.field label="كلمة المرور الجديدة" name="password" type="password" required autocomplete="new-password" :error="$errors->updatePassword->first('password')" />
                    <x-z.field label="تأكيد كلمة المرور" name="password_confirmation" type="password" required autocomplete="new-password" :error="$errors->updatePassword->first('password_confirmation')" />

                    <div class="app-form-actions app-col-span-2">
                        <button type="submit" class="z-btn"><i class="pi pi-key"></i><span>تغيير كلمة المرور</span></button>
                    </div>
                </form>
            </x-z.card>
        </div>
    </section>

    @can('manage users')
        <section class="z-section">
            <x-z.card title="حسابي في فريق العمل" hint="بيانات الوظيفة والراتب كما سجلتها الإدارة">
                <div class="app-kv"><span>{{ __('الفرع') }}</span><span>{{ $user->branch?->name ?? tenant()?->name }}</span></div>
                <div class="app-kv"><span>{{ __('الدور') }}</span><span class="z-tag z-tag-info">{{ __($user->roles->first()?->name ?? '—') }}</span></div>
                <div class="app-kv"><span>{{ __('تاريخ التعيين') }}</span><span class="z-num">{{ $user->hire_date?->format('Y-m-d') ?? '—' }}</span></div>
                <div class="app-kv"><span>{{ __('الحالة') }}</span>
                    @if ($user->is_active)
                        <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                    @else
                        <span class="z-tag"><i class="pi pi-ban"></i>موقوف</span>
                    @endif
                </div>
            </x-z.card>
        </section>
    @endcan
@endsection
