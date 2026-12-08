@props([
    'code',
    'icon',
    'title',
    'message',
    'retry' => false,
])

<x-guest-layout :title="$code . ' — ' . $title">
    <div class="app-auth-form app-error-page" role="alert">
        <div class="app-error-head">
            <span class="app-error-icon"><i class="pi {{ $icon }}" aria-hidden="true"></i></span>
            <span class="app-error-code z-num">{{ $code }}</span>
        </div>
        <div class="app-auth-head">
            <h2>{{ $title }}</h2>
            <p>{{ $message }}</p>
        </div>

        <div class="app-form-actions">
            @if ($retry)
                <a class="z-btn" href="{{ url()->current() }}"><i class="pi pi-refresh"></i><span>إعادة المحاولة</span></a>
            @else
                <button type="button" class="z-btn" data-history-back><i class="pi pi-arrow-right"></i><span>الرجوع</span></button>
            @endif
            @auth
                <a class="z-btn z-btn-outlined" href="{{ route('dashboard') }}"><i class="pi pi-home"></i><span>لوحة التحكم</span></a>
            @else
                <a class="z-btn z-btn-outlined" href="{{ route('login') }}"><i class="pi pi-sign-in"></i><span>تسجيل الدخول</span></a>
            @endauth
        </div>
    </div>
</x-guest-layout>
