<x-guest-layout>
    <div class="app-auth-card">
        <div class="app-auth-brand">
            <img src="{{ asset('images/logo.jpg') }}" alt="نظام إدارة الحضانات">
            <div>
                <h2>أنشئ روضتك على النظام</h2>
                <p>دقيقتان فقط: بيانات الروضة ثم حساب المدير — وتجرب النظام كاملاً</p>
            </div>
        </div>

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="app-field">
                <label class="app-field-label" for="nursery_name">اسم الروضة <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-building"></i>
                    <input class="z-input @error('nursery_name') app-input-bad @enderror" id="nursery_name" type="text" name="nursery_name" value="{{ old('nursery_name') }}" required autofocus placeholder="روضة الأمل">
                </div>
                @error('nursery_name')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="branch_name">المقر الأول <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-map-marker"></i>
                    <input class="z-input @error('branch_name') app-input-bad @enderror" id="branch_name" type="text" name="branch_name" value="{{ old('branch_name', 'الفرع الرئيسي') }}" required>
                </div>
                @error('branch_name')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="phone">هاتف الروضة</label>
                <div class="z-field">
                    <i class="pi pi-phone"></i>
                    <input class="z-input @error('phone') app-input-bad @enderror" id="phone" type="text" name="phone" value="{{ old('phone') }}" dir="ltr" placeholder="01xxxxxxxxx">
                </div>
                @error('phone')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="name">اسمك (مدير الروضة) <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-user"></i>
                    <input class="z-input @error('name') app-input-bad @enderror" id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
                </div>
                @error('name')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="email">البريد الإلكتروني <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-envelope"></i>
                    <input class="z-input @error('email') app-input-bad @enderror" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@example.com" dir="ltr">
                </div>
                @error('email')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="password">كلمة المرور <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-lock"></i>
                    <input class="z-input @error('password') app-input-bad @enderror" id="password" type="password" name="password" required autocomplete="new-password" placeholder="••••••••">
                </div>
                @error('password')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="password_confirmation">تأكيد كلمة المرور <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-lock"></i>
                    <input class="z-input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••">
                </div>
            </div>

            <button type="submit" class="z-btn app-btn-block" style="margin-top:8px">
                <i class="pi pi-sparkles"></i><span>إنشاء الروضة والبدء</span>
            </button>
        </form>

        @if (session('error'))
            <div hidden data-flash="{{ session('error') }}" data-flash-severity="danger" data-flash-summary="خطأ"></div>
        @endif
    </div>

    <p class="app-auth-alt">لديك حساب بالفعل؟ <a class="z-link" href="{{ route('login') }}">سجّل دخولك من هنا</a></p>
</x-guest-layout>
