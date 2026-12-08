<x-guest-layout>
    @section('title', 'إعادة تعيين كلمة المرور')
    <div class="app-auth-form">
        <div class="app-auth-head">
            <h2>كلمة مرور جديدة</h2>
            <p>اختر كلمة مرور قوية لحسابك</p>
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
                    <button type="button" class="app-password-toggle" data-toggle-password aria-label="إظهار كلمة المرور" aria-pressed="false"><i class="pi pi-eye" aria-hidden="true"></i></button>
                </div>
                @error('password')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="password_confirmation">تأكيد كلمة المرور <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-lock"></i>
                    <input class="z-input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••">
                    <button type="button" class="app-password-toggle" data-toggle-password aria-label="إظهار كلمة المرور" aria-pressed="false"><i class="pi pi-eye" aria-hidden="true"></i></button>
                </div>
            </div>

            <button type="submit" class="z-btn app-btn-block" style="margin-top:8px">
                <i class="pi pi-key"></i><span>إعادة تعيين كلمة المرور</span>
            </button>
        </form>
    </div>

    <p class="app-auth-alt"><a class="z-link" href="{{ route('login') }}">العودة لتسجيل الدخول</a></p>
</x-guest-layout>
