<x-guest-layout>
    <div class="app-auth-card">
        <div class="app-auth-brand">
            <img src="{{ asset('images/logo.jpg') }}" alt="نظام إدارة الحضانات">
            <div>
                <h2>كلمة مرور جديدة</h2>
                <p>اختر كلمة مرور قوية لحسابك</p>
            </div>
        </div>

        <form method="POST" action="{{ route('password.store') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div class="app-field">
                <label class="app-field-label" for="email">البريد الإلكتروني <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-envelope"></i>
                    <input class="z-input @error('email') app-input-bad @enderror" id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" placeholder="you@example.com" dir="ltr">
                </div>
                @error('email')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="password">كلمة المرور الجديدة <b class="app-req">*</b></label>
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
                <i class="pi pi-key"></i><span>إعادة تعيين كلمة المرور</span>
            </button>
        </form>
    </div>

    <p class="app-auth-alt"><a class="z-link" href="{{ route('login') }}">العودة لتسجيل الدخول</a></p>
</x-guest-layout>
