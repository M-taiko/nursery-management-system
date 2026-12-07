<x-guest-layout>
    <div class="app-auth-card">
        <div class="app-auth-brand">
            <img src="{{ asset('images/logo.jpg') }}" alt="نظام إدارة الحضانات">
            <div>
                <h2>تأكيد البريد الإلكتروني</h2>
                <p>أرسلنا رابط تأكيد إلى بريدك — اتبعه لتفعيل الحساب</p>
            </div>
        </div>

        @if (session('status') === 'verification-link-sent')
            <div hidden data-flash="تم إرسال رابط تأكيد جديد إلى بريدك الإلكتروني" data-flash-severity="success" data-flash-summary="تم الإرسال"></div>
        @endif

        <div style="display:flex;flex-direction:column;gap:0.75rem">
            <small class="app-muted">لم يصلك الرابط؟ يمكنك طلب رابط جديد.</small>

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="z-btn app-btn-block">
                    <i class="pi pi-send"></i><span>إعادة إرسال رابط التأكيد</span>
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="z-btn z-btn-outlined app-btn-block">
                    <i class="pi pi-sign-out"></i><span>تسجيل الخروج</span>
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
