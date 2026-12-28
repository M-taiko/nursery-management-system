<x-guest-layout>
    <div class="app-auth-form">
        <div class="app-auth-head">
            <h2>مرحباً بك مجدداً</h2>
            <p>سجّل دخولك لمتابعة إدارة روضتك</p>
        </div>

        @if (session('status'))
            <div hidden data-flash="{{ session('status') }}" data-flash-severity="info" data-flash-summary="تنبيه"></div>
        @endif
        @if (session('success'))
            <div hidden data-flash="{{ session('success') }}" data-flash-severity="success" data-flash-summary="تم"></div>
        @endif
        @if (session('error'))
            <div hidden data-flash="{{ session('error') }}" data-flash-severity="danger" data-flash-summary="خطأ"></div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="app-field">
                <label class="app-field-label" for="email">البريد الإلكتروني أو رقم الهاتف</label>
                <div class="z-field">
                    <i class="pi pi-envelope"></i>
                    <input class="z-input z-ltr-text @error('email') app-input-bad @enderror" id="email" type="text" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@example.com أو 01012345678" dir="ltr">
                </div>
                @error('email')<small class="z-field-error">{{ $message }}</small>@enderror
            </div>

            <div class="app-field">
                <label class="app-field-label" for="password">كلمة المرور</label>
                <div class="z-field">
                    <i class="pi pi-lock"></i>
                    <input class="z-input @error('password') app-input-bad @enderror" id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                    <button type="button" class="app-password-toggle" data-toggle-password aria-label="إظهار كلمة المرور" aria-pressed="false"><i class="pi pi-eye" aria-hidden="true"></i></button>
                </div>
                @error('password')<small class="z-field-error">{{ $message }}</small>@enderror
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap">
                <label class="app-switch-field" style="margin:0">
                    <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span>تذكرني</span>
                </label>
                @if (Route::has('password.request'))
                    <a class="z-link" href="{{ route('password.request') }}">نسيت كلمة المرور؟</a>
                @endif
            </div>

            <button type="submit" class="z-btn app-btn-block">
                <i class="pi pi-sign-in"></i><span>تسجيل الدخول</span>
            </button>
        </form>

        <div class="app-auth-demo">
            <small>حسابات تجريبية — كلمة المرور <code>password</code>:</small>
            <div class="app-auth-demo-rows">
                <button type="button" data-demo-fill="owner@rawda.test">المالك</button>
                <button type="button" data-demo-fill="admin@rawda.test">المدير</button>
                <button type="button" data-demo-fill="teacher@rawda.test">معلم</button>
                <button type="button" data-demo-fill="accountant@rawda.test">محاسب</button>
                <button type="button" data-demo-fill="parent@rawda.test">ولي أمر</button>
            </div>
        </div>
    </div>

    @if (Route::has('register'))
        <p class="app-auth-alt">تملك روضة وتريد تجربة النظام؟ <a class="z-link" href="{{ route('register') }}">أنشئ حساباً جديداً</a></p>
    @endif

    @push('scripts')
        <script>
            document.querySelectorAll('[data-demo-fill]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('email').value = btn.dataset.demoFill;
                    document.getElementById('password').value = 'password';
                    document.getElementById('password').focus();
                });
            });
        </script>
    @endpush
</x-guest-layout>
