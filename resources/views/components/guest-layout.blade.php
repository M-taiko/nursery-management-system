<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('title', 'تسجيل الدخول') — نظام إدارة الحضانات</title>

    <link rel="manifest" href="/manifest.json">

    <link rel="stylesheet" href="{{ asset('assets/zad/icons/primeicons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-shell.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-nav.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-kit.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-controls.css') }}">

    @vite('resources/js/app.js')
    @stack('styles')
</head>
<body class="zad zad-dark zad-nav-primary app-auth">

<header class="z-topbar">
    <a class="z-logo app-logo" href="{{ route('login') }}" aria-label="نظام إدارة الحضانات">
        <img src="{{ asset('images/logo.jpg') }}" alt="نظام إدارة الحضانات">
        <span class="app-logo-name">نظام إدارة الحضانات</span>
    </a>
    <ul class="z-bar-items" style="margin-inline-start:auto">
        <li><button type="button" class="z-btn-bar" data-zad-toggle="theme" aria-label="تبديل الوضع الليلي"><i class="pi pi-sun" data-zad-theme-icon aria-hidden="true"></i></button></li>
    </ul>
</header>

<main class="z-content app-auth-content">
    <div class="z-workspace">
        <div class="z-workspace-inner app-auth-inner">
            {{ $slot }}
        </div>
    </div>
</main>

<script src="{{ asset('assets/zad/js/zad-ui.js') }}"></script>
<script>window.addEventListener('DOMContentLoaded', () => ZadUI.mount(document.querySelector('.zad')));</script>
@stack('scripts')
</body>
</html>
