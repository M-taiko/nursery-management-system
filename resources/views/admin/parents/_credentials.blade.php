{{-- Shown once, after the redirect that created an account or reset its password. --}}
@if ($credentials = session('guardian-credentials'))
    @php
        $message = "مرحباً {$credentials['name']}،\nهذه بيانات دخولك إلى بوابة أولياء الأمور في " . (tenant()?->name ?? 'الروضة') . ":\nرقم الهاتف: {$credentials['phone']}\nكلمة المرور: {$credentials['password']}\nرابط الدخول: " . route('login');
        $whatsapp = App\Support\PhoneNumber::whatsappLink($credentials['phone'], $message);
    @endphp

    <div class="z-dialog-mask" id="dlg-guardian-credentials" data-zad-static>
        <div class="z-dialog" role="dialog" aria-modal="true" aria-labelledby="dlg-guardian-credentials-title" aria-describedby="dlg-guardian-credentials-hint">
            <div class="z-dialog-head">
                <span class="z-dialog-title" id="dlg-guardian-credentials-title">بيانات دخول {{ $credentials['name'] }}</span>
                <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
            </div>
            <div class="z-dialog-body">
                <p id="dlg-guardian-credentials-hint" class="app-muted">تُعرض كلمة المرور هذه المرة فقط — انسخها أو أرسلها لولي الأمر الآن.</p>
                <div class="app-form-grid">
                    <div class="app-field">
                        <label class="app-field-label" for="guardian-credentials-phone">رقم الهاتف</label>
                        <input class="z-input z-input-fluid z-num z-ltr-text" id="guardian-credentials-phone" type="text" value="{{ $credentials['phone'] }}" readonly dir="ltr">
                    </div>
                    <div class="app-field">
                        <label class="app-field-label" for="guardian-credentials-password">كلمة المرور</label>
                        <div class="z-field">
                            <input class="z-input z-input-fluid z-ltr-text" id="guardian-credentials-password" type="text" value="{{ $credentials['password'] }}" readonly dir="ltr">
                            <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-copy-password="{{ $credentials['password'] }}" data-copied-text="تم نسخ كلمة المرور" data-zad-tooltip="نسخ" aria-label="نسخ كلمة المرور"><i class="pi pi-copy"></i></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="z-dialog-foot">
                <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>{{ __('إغلاق') }}</span></button>
                @if ($whatsapp)
                    <a class="z-btn" href="{{ $whatsapp }}" target="_blank" rel="noopener"><i class="pi pi-send"></i><span>إرسال البيانات عبر واتساب</span></a>
                @endif
            </div>
        </div>
    </div>
@endif
