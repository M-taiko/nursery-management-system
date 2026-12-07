<x-guest-layout>
    <div class="app-auth-card">
        <div class="app-auth-brand">
            <img src="{{ asset('images/logo.jpg') }}" alt="نظام إدارة الحضانات">
            <div>
                <h2>نسيت كلمة المرور؟</h2>
                <p>أدخل بريدك وسنرسل لك رابط إعادة التعيين</p>
            </div>
        </div>

        @if (session('status'))
            <div hidden data-flash="{{ session('status') }}" data-flash-severity="info" data-flash-summary="تم الإرسال"></div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div class="app-field">
                <label class="app-field-label" for="email">البريد الإلكتروني <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-envelope"></i>
                    <input class="z-input @error('email') app-input-bad @enderror" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@example.com" dir="ltr">
                </div>
                @error('email')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <button type="submit" class="z-btn app-btn-block" style="margin-top:8px">
                <i class="pi pi-send"></i><span>إرسال رابط إعادة التعيين</span>
            </button>
        </form>
    </div>

    <p class="app-auth-alt"><a class="z-link" href="{{ route('login') }}">العودة لتسجيل الدخول</a></p>
</x-guest-layout>
