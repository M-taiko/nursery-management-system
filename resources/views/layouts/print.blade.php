<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'طباعة')</title>

    <link rel="stylesheet" href="{{ asset('assets/zad/icons/primeicons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-shell.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-kit.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zad/css/zad-controls.css') }}">

    <style>
        body.app-print-body { background: #fff; }
        .app-print-sheet { max-width: 60rem; margin: 0 auto; padding: 1.5rem; background: #fff; }
        .app-print-bar { display: flex; justify-content: flex-end; gap: .5rem; margin-bottom: 1rem; }
        @media print { .app-print-bar { display: none; } }
    </style>
</head>
<body class="zad app-print-body" dir="rtl">
<div class="app-print-sheet">
    <div class="app-print-bar">
        <button type="button" class="z-btn" onclick="window.print()"><i class="pi pi-print"></i><span>طباعة</span></button>
        <button type="button" class="z-btn z-btn-outlined" onclick="window.close()"><span>إغلاق</span></button>
    </div>
    @yield('content')
</div>
</body>
</html>
