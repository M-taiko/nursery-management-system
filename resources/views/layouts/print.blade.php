<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'طباعة')</title>

    <link rel="stylesheet" href="{{ zad_asset('icons/primeicons.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-fonts.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-tokens.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-shell.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-kit.css') }}">
    <link rel="stylesheet" href="{{ zad_asset('css/zad-controls.css') }}">

    <style>
        body.app-print-body { background: #fff; }
        .app-print-sheet { max-width: 60rem; margin: 0 auto; padding: 1.5rem; background: #fff; }
        .app-print-bar { display: flex; justify-content: flex-end; gap: .5rem; margin-bottom: 1rem; }
        @media print { .app-print-bar { display: none; } }

        /* Read on a phone before it is printed; the paper layout is untouched. */
        @media screen and (max-width: 40rem) {
            .app-print-sheet { padding: 1rem; }
            .app-print-sheet .app-print-header { flex-wrap: wrap; }
            .app-print-sheet .app-print-header > div { min-width: 0; overflow-wrap: anywhere; }
            .app-print-sheet .z-table :is(th, td) { padding: .5rem; white-space: normal; }
            .app-print-sheet .z-table { font-size: .875rem; }
            .app-print-sheet .z-table .z-cell { overflow-wrap: anywhere; }
            .app-print-sheet .app-print-signatures { flex-wrap: wrap; gap: 2rem 1rem; }
            .app-print-sheet .app-print-signatures > div { flex: 1 1 7rem; width: auto; }
            .app-print-sheet .app-print-signatures span { min-width: 0; }
            .app-print-sheet .app-voucher-row { grid-template-columns: minmax(0, 1fr); gap: .25rem; }
        }
    </style>
    @stack('styles')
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
