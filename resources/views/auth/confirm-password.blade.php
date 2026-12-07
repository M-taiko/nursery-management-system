<x-guest-layout>
    <div class="app-auth-card">
        <div class="app-auth-brand">
            <img src="{{ asset('images/logo.jpg') }}" alt="نظام إدارة الحضانات">
            <div>
                <h2>تأكيد كلمة المرور</h2>
                <p>هذه منطقة حساسة — أكّد كلمة مرورك للمتابعة</p>
            </div>
        </div>

        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <div class="app-field">
                <label class="app-field-label" for="password">كلمة المرور <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-lock"></i>
                    <input class="z-input @error('password') app-input-bad @enderror" id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </div>
                @error('password')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <button type="submit" class="z-btn app-btn-block" style="margin-top:8px">
                <i class="pi pi-check"></i><span>تأكيد ومتابعة</span>
            </button>
        </form>
    </div>
</x-guest-layout>
