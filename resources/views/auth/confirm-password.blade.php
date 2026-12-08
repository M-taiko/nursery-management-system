<x-guest-layout>
    @section('title', 'تأكيد كلمة المرور')
    <div class="app-auth-form">
        <div class="app-auth-head">
            <h2>تأكيد كلمة المرور</h2>
            <p>هذه منطقة حساسة — أكّد كلمة مرورك للمتابعة</p>
        </div>

        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <div class="app-field">
                <label class="app-field-label" for="password">كلمة المرور <b class="app-req">*</b></label>
                <div class="z-field">
                    <i class="pi pi-lock"></i>
                    <input class="z-input @error('password') app-input-bad @enderror" id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                    <button type="button" class="app-password-toggle" data-toggle-password aria-label="إظهار كلمة المرور" aria-pressed="false"><i class="pi pi-eye" aria-hidden="true"></i></button>
                </div>
                @error('password')<small class="app-field-error">{{ $message }}</small>@enderror
            </div>

            <button type="submit" class="z-btn app-btn-block" style="margin-top:8px">
                <i class="pi pi-check"></i><span>تأكيد ومتابعة</span>
            </button>
        </form>
    </div>
</x-guest-layout>
