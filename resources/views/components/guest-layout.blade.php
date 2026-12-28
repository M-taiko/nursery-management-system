<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <title>@hasSection('title')@yield('title')@else{{ $attributes->get('title', 'تسجيل الدخول') }}@endif — {{ config('app.name') }}</title>

    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/nursery-mark.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">

    {{-- Zad pattern: frozen assets, original load order --}}
    <link rel="stylesheet" href="{{ zad_asset('icons/primeicons.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-fonts.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-tokens.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-shell.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-nav.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-kit.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-controls.css') }}">

    {{-- Render-blocking on purpose: the Vite stylesheet arrives with the script, so without it every
         image paints at natural size for a frame before it is sized. --}}
    <style>img { max-width: 100%; }</style>
    @vite('resources/js/app.js')
    @stack('styles')
</head>
<body class="zad zad-nav-primary app-auth" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <script>
        // The kit only restores a dark preference; light is the one that has to be applied before first paint.
        if (localStorage.getItem('zad-theme') !== 'light') document.body.classList.add('zad-dark');
    </script>

<div class="app-auth-split">
    <aside class="app-auth-showcase">
        <div class="app-auth-showcase-inner">
            <div class="app-auth-showcase-brand">
                <x-brand-mark :size="64" :alt="config('app.name')" />
                <div>
                    <h1>{{ config('app.name') }}</h1>
                    <p>كل ما تحتاجه روضتك في مكان واحد — من الحضور إلى التحصيل</p>
                </div>
            </div>

            <ul class="app-auth-points">
                <li><i class="pi pi-users"></i><span>ملفات الأطفال والحضور اليومي مع نقطة استلام آمنة</span></li>
                <li><i class="pi pi-receipt"></i><span>اشتراكات وفواتير وتحصيل مع خصم الأشقاء تلقائياً</span></li>
                <li><i class="pi pi-bell"></i><span>بوابة أولياء الأمور: تقييمات وصور وإشعارات لحظية</span></li>
                <li><i class="pi pi-chart-line"></i><span>لوحات متابعة وتقارير مالية ومسير رواتب</span></li>
            </ul>

            <div class="app-auth-showcase-foot">
                نظام متعدد الفروع — كل فرع ببياناته وفريقه وصلاحياته
            </div>
        </div>
    </aside>

    <main class="app-auth-panel">
        <div class="app-auth-panel-inner">
            {{ $slot }}
        </div>
    </main>
</div>

<button type="button" class="z-btn-bar app-auth-theme" data-zad-toggle="theme" aria-label="تبديل الوضع الليلي"><i class="pi pi-sun" data-zad-theme-icon aria-hidden="true"></i></button>

<script src="{{ zad_asset('js/zad-ui.js') }}"></script>
<script>window.addEventListener('DOMContentLoaded', () => ZadUI.mount(document.querySelector('.zad')));</script>
<script>
    // Error pages: "back" falls back to the dashboard when there is no history.
    document.addEventListener('click', function (e) {
        const back = e.target.closest('[data-history-back]');
        if (!back) return;
        if (history.length > 1) history.back();
        else window.location.assign(document.querySelector('a[href$="/dashboard"], a[href$="/login"]'));
    });

    // Password fields: reveal/cloak toggle on every auth page.
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-toggle-password]');
        if (!btn) return;
        const input = btn.closest('.z-field')?.querySelector('input');
        if (!input) return;
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        btn.setAttribute('aria-pressed', String(reveal));
        btn.setAttribute('aria-label', reveal ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        const icon = btn.querySelector('i');
        if (icon) icon.className = reveal ? 'pi pi-eye-slash' : 'pi pi-eye';
    });
</script>
@stack('scripts')
</body>
</html>
