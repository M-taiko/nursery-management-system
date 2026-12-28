@php
    $user = auth()->user();
    $nav = app(\App\Support\Nav::class);
    $navModel = $nav->model($user);
    $crumbs = $nav->crumbs();
    $tabs = $nav->openTabs($user);
    $currentUrl = url()->current();
    $currentNavRoute = $nav->currentPage()['route'] ?? request()->route()->getName();
    $branches = app(\App\Tenancy\TenantContext::class)->branchesFor($user);
    $unreadNotifications = $user->unreadNotifications->take(30);
    $latestNotifications = $user->notifications->take(6);
    $tenant = tenant();
    // The owner reads every nursery's notifications in one page; everyone else reads their own.
    $allNotificationsUrl = $user->is_super_admin ? route('platform.notifications.index') : route('notifications.index');
    $searchItems = collect($navModel['modules'])
        ->flatMap(fn ($module) => collect($module['loose'] ?? [])->map(fn ($row) => $row + ['module' => $module['label']])
            ->merge(collect($module['sections'] ?? [])->flatMap(fn ($section) => collect($section['items'])->map(fn ($row) => $row + ['module' => $module['label'] . ' · ' . $section['label']]))))
        ->values()
        ->map(fn ($row) => ['label' => $row['label'], 'module' => $row['module'], 'icon' => $row['icon'], 'href' => $row['href']])
        ->all();
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('title', config('app.name')) @hasSection('title') — {{ $tenant?->name ?? config('app.name') }}@endif</title>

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
<body class="zad zad-nav-primary" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<script>
    // The kit only restores a dark preference; light is the one that has to be applied before first paint.
    if (localStorage.getItem('zad-theme') !== 'light') document.body.classList.add('zad-dark');
</script>

<header class="z-topbar">
    {{-- The nursery's own logo belongs to the topbar alone, and only once a nursery is entered. --}}
    <a class="z-logo app-logo" href="{{ $navModel['roots'][0]['href'] }}" aria-label="{{ $tenant?->name ?? config('app.name') }}">
        <x-nursery-logo :nursery="$tenant" :alt="$tenant?->name" :size="40" />
        <span class="app-logo-name">{{ $tenant?->name ?? config('app.name') }}</span>
    </a>

    {{-- Open-page tabs (SLOT: server-side session list) --}}
    <ul class="z-tabs">
        @foreach ($tabs as $key => $tab)
            <li>
                <a href="{{ $tab['url'] }}" @class(['z-tab' => true, 'is-active' => ($tab['route'] ?? null) === $currentNavRoute]) @if (($tab['route'] ?? null) === $currentNavRoute) aria-current="page" @endif>{{ $tab['title'] }}</a>
                <button type="button" class="z-tab-close" data-zad-tab-close data-tab-key="{{ $key }}" aria-label="إغلاق {{ $tab['title'] }}"><i class="pi pi-times"></i></button>
            </li>
        @endforeach
    </ul>

    <div class="z-search-host">
        <button type="button" class="z-search" data-zad-popover="search">
            <i class="pi pi-search" aria-hidden="true"></i><span class="z-search-text">ابحث في الصفحات</span><kbd class="z-search-kbd">Ctrl K</kbd>
        </button>
    </div>

    <ul class="z-bar-items">
        <li><button type="button" class="z-btn-bar" data-zad-toggle="theme" aria-label="تبديل الوضع الليلي"><i class="pi pi-sun" data-zad-theme-icon aria-hidden="true"></i></button></li>
        <li><button type="button" class="z-btn-bar-fullscreen" data-zad-toggle="fullscreen" aria-label="ملء الشاشة"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M32 32C14.3 32 0 46.3 0 64l0 96c0 17.7 14.3 32 32 32s32-14.3 32-32l0-64 64 0c17.7 0 32-14.3 32-32s-14.3-32-32-32L32 32zM64 352c0-17.7-14.3-32-32-32s-32 14.3-32 32l0 96c0 17.7 14.3 32 32 32l96 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-64 0 0-64zM320 32c-17.7 0-32 14.3-32 32s14.3 32 32 32l64 0 0 64c0 17.7 14.3 32 32 32s32-14.3 32-32l0-96c0-17.7-14.3-32-32-32l-96 0zM448 352c0-17.7-14.3-32-32-32s-32 14.3-32 32l0 64-64 0c-17.7 0-32 14.3-32 32s14.3 32 32 32l96 0c17.7 0 32-14.3 32-32l0-96z"/></svg></button></li>
        <li><button type="button" class="z-btn-bar" data-zad-popover="notifications" data-zad-autofocus="false" data-zad-tooltip="الإشعارات" aria-label="الإشعارات" aria-expanded="false">
            <span class="z-bell-wrap"><i class="pi pi-bell" aria-hidden="true"></i>@if ($unreadNotifications->isNotEmpty())<span class="z-bell-badge"><span>{{ $unreadNotifications->count() }}</span></span>@endif</span>
        </button></li>
        <li><button type="button" class="z-btn-bar z-account" data-zad-popover="account" data-zad-autofocus="false" aria-expanded="false">
            <span class="z-avatar z-avatar--brand" aria-hidden="true">{{ $user->initials }}</span>
            <span class="z-account-text"><span class="z-account-name">{{ $user->name }}</span><span class="z-account-tenant">{{ current_branch()?->name ?? $tenant?->name }}</span></span>
            <i class="pi pi-angle-down z-chevron" aria-hidden="true"></i>
        </button></li>
    </ul>
    <button type="button" class="z-menu-button" aria-label="القائمة"><span></span></button>
</header>

<aside class="z-nav-column">
    <div class="z-nav-menu"><div class="z-nav-scroll" data-zad-nav-slot="z-nav-static"></div></div>
    <div class="z-nav-menu" data-zad-nav-slot="rail"></div>
</aside>
<div class="z-nav-flyout" role="menu">
    <div class="z-nav-flyout-header"><i class="pi pi-folder z-nav-icon" aria-hidden="true"></i><span>الوحدة</span></div>
    <div class="z-nav-flyout-body"><div class="z-nav-panel"></div></div>
</div>
<div class="z-nav-drawer z-nav-menu">
    <div class="z-nav-drawer-header">
        <div class="z-nav-drawer-brand">
            <span class="z-logo"><x-brand-mark :size="40" alt="" /></span>
            <span class="z-nav-drawer-tenant">{{ $tenant?->name ?? config('app.name') }}</span>
        </div>
        <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-drawer-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
    </div>
    <div class="z-nav-drawer-body z-nav-scroll" data-zad-nav-slot="z-nav-drawer-body"></div>
</div>
<div class="z-nav-drawer z-nav-sheet z-nav-menu">
    <div class="z-nav-drawer-header">
        <div class="z-nav-drawer-brand">
            <span class="z-logo"><x-brand-mark :size="40" alt="" /></span>
            <span class="z-nav-drawer-tenant">{{ $tenant?->name ?? config('app.name') }}</span>
        </div>
        <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-sheet-close aria-label="إغلاق القائمة"><i class="pi pi-times"></i></button>
    </div>
    <div class="z-nav-drawer-body z-nav-scroll" data-zad-nav-slot="z-nav-sheet-body"></div>
</div>
<div class="z-overlay-mask"></div>
<div class="z-sheet-mask"></div>
<div class="z-nav-edge"></div>

<div class="z-dock">
    <button type="button" class="z-dock-arrow" data-zad-dock-toggle aria-label="إرساء أو تحرير القائمة"><i class="pi pi-angle-double-left"></i></button>
    <button type="button" data-zad-popover="dock-menu" data-zad-autofocus="false" aria-label="شكل القائمة" aria-expanded="false"><i class="pi pi-sliders-h"></i></button>
</div>

<main class="z-content">
    <div class="z-workspace">
        <div class="z-workspace-inner">
            <nav class="z-crumbs" aria-label="مسار الصفحة"><ol>
                <li><div class="z-crumb-pill">
                    @foreach ($crumbs as $i => $crumb)
                        @if ($i > 0)<i class="pi pi-angle-right z-crumb-sep" aria-hidden="true"></i>@endif
                        <span @class(['z-crumb' => true, 'is-current' => $i === count($crumbs) - 1]) @if ($i === count($crumbs) - 1) aria-current="page" @endif><i class="pi {{ $crumb['icon'] }}" aria-hidden="true"></i><span class="z-crumb-label">{{ $crumb['label'] }}</span></span>
                    @endforeach
                </div></li>
            </ol></nav>

            @if (session('success'))
                <div hidden data-flash="{{ session('success') }}" data-flash-severity="success" data-flash-summary="تم"></div>
            @endif
            @if (session('error'))
                <div hidden data-flash="{{ session('error') }}" data-flash-severity="danger" data-flash-summary="خطأ"></div>
            @endif

            <div class="z-page">
                @yield('content')
            </div>
        </div>
    </div>
</main>

{{-- Popovers --}}
<div class="z-popover z-popover--bar" id="search" style="min-width:22rem" role="dialog" aria-label="بحث">
    <div class="z-field"><i class="pi pi-search"></i><input id="app-search-input" class="z-input z-input-fluid" type="text" placeholder="ابحث في الصفحات…" aria-label="ابحث في الصفحات"></div>
    <ul class="z-menu" id="app-search-results" style="margin-top:.5rem"></ul>
</div>
<div class="z-popover z-popover--bar" id="notifications" style="min-width:22rem" role="dialog" aria-label="الإشعارات">
    <div class="z-popover-head">الإشعارات<a class="z-link" href="{{ $allNotificationsUrl }}">عرض الكل</a></div>
    <ul class="z-menu">
        @forelse ($latestNotifications as $notification)
            <li>
                <a class="z-menu-item" href="{{ $notification->data['route'] ?? route('notifications.index') }}">
                    <i class="pi {{ \App\Support\NotificationIcons::for($notification->data['kind'] ?? '') }}"></i>
                    <span>{{ \App\Support\NotificationText::for($notification) }}</span>
                    @if (! $notification->read_at)<span class="z-badge z-badge-danger z-badge-sm">جديد</span>@endif
                </a>
            </li>
        @empty
            <li><span class="z-menu-item"><i class="pi pi-inbox"></i>لا توجد إشعارات</span></li>
        @endforelse
    </ul>
</div>
<div class="z-popover z-popover--bar" id="account" style="min-width:17rem" role="menu" aria-label="الحساب">
    <div class="z-popover-head"><span class="z-avatar z-avatar--brand">{{ $user->initials }}</span> {{ $user->name }}</div>
    @php($nurseryOptions = app(\App\Tenancy\TenantContext::class)->nurseryOptions($user))
    {{-- The owner picks among every nursery, or none at all; an account with several nurseries picks among its own. --}}
    @if ($user->is_super_admin ? $nurseryOptions->isNotEmpty() : $nurseryOptions->count() > 1)
        <form method="POST" action="{{ route('nursery.switch') }}" class="z-popover-head app-branch-form">
            @csrf
            <i class="pi pi-building"></i>
            <select name="nursery_id" class="z-input z-input-sm" onchange="this.form.submit()" aria-label="الروضة الحالية">
                @if ($tenant === null || $user->is_super_admin)
                    <option value="" @selected($tenant === null)>خارج الحضانات</option>
                @endif
                @foreach ($nurseryOptions as $nurseryOption)
                    <option value="{{ $nurseryOption->id }}" @selected($tenant?->id === $nurseryOption->id)>{{ $nurseryOption->name }}</option>
                @endforeach
            </select>
        </form>
    @endif
    @if (count($branches) > 1)
        <form method="POST" action="{{ route('branch.switch') }}" class="z-popover-head app-branch-form">
            @csrf
            <i class="pi pi-building"></i>
            <select name="branch_id" class="z-input z-input-sm" onchange="this.form.submit()" aria-label="الفرع الحالي">
                <option value="" @selected(current_branch() === null)>{{ __('كل الفروع') }}</option>
                @foreach ($branches as $branchItem)
                    <option value="{{ $branchItem->id }}" @selected(current_branch()?->id === $branchItem->id)>{{ $branchItem->name }}</option>
                @endforeach
            </select>
        </form>
    @endif
    <ul class="z-menu">
        <li><a class="z-menu-item" href="{{ route('profile.edit') }}"><i class="pi pi-user"></i>الملف الشخصي</a></li>
        <li><a class="z-menu-item" href="{{ route('notifications.index') }}"><i class="pi pi-bell"></i>الإشعارات</a></li>
        @if ($tenant !== null && $user->can('manage settings') && route_exists('admin.settings.edit'))
            <li><a class="z-menu-item" href="{{ route('admin.settings.edit') }}"><i class="pi pi-cog"></i>إعدادات الحضانة</a></li>
        @endif
        @if ($user->is_super_admin)
            @if ($tenant !== null)
                <li>
                    <form method="POST" action="{{ route('platform.leave') }}">
                        @csrf
                        <button type="submit" class="z-menu-item"><i class="pi pi-undo"></i>الخروج من {{ $tenant->name }}</button>
                    </form>
                </li>
            @endif
            <li><a class="z-menu-item" href="{{ route('platform.nurseries.index') }}"><i class="pi pi-globe"></i>إدارة الحضانات</a></li>
        @endif
        <li><div class="z-menu-sep"></div></li>
        <li>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="z-menu-item z-menu-item-danger"><i class="pi pi-sign-out"></i>تسجيل الخروج</button>
            </form>
        </li>
    </ul>
</div>
<div class="z-dock-menu z-popover" id="dock-menu" role="menu" aria-label="شكل القائمة">
    <h3>تخطيط القائمة</h3>
    <button type="button" class="z-dock-option" data-zad-mode="static"><span class="z-dock-thumb"></span><span class="z-dock-option-label">قائمة كاملة</span><i class="pi pi-check z-dock-check"></i></button>
    <button type="button" class="z-dock-option" data-zad-mode="slim-plus"><span class="z-dock-thumb"></span><span class="z-dock-option-label">شريط ضيق بالأسماء</span><i class="pi pi-check z-dock-check"></i></button>
    <button type="button" class="z-dock-option" data-zad-mode="slim"><span class="z-dock-thumb"></span><span class="z-dock-option-label">شريط ضيق بالأيقونات</span><i class="pi pi-check z-dock-check"></i></button>
    <button type="button" class="z-dock-option" data-zad-mode="overlay"><span class="z-dock-thumb"></span><span class="z-dock-option-label">درج منسدل</span><i class="pi pi-check z-dock-check"></i></button>
    <h3>اللون</h3>
    <button type="button" class="z-dock-swatch" data-zad-tooltip="لون القائمة" aria-label="تبديل لون القائمة"></button>
</div>

<script src="{{ zad_asset('js/zad-ui.js') }}"></script>
<script src="{{ zad_asset('js/zad-render.js') }}"></script>
<script>
    window.addEventListener('DOMContentLoaded', () => {
        const root = document.querySelector('.zad');
        ZadRender.nav(root, @json($navModel));
        ZadUI.mount(root);

        // Ctrl-K page search over the nav model.
        const items = @json($searchItems);
        const input = document.getElementById('app-search-input');
        const results = document.getElementById('app-search-results');

        const render = (term) => {
            const found = items
                .filter((item) => !term || item.label.includes(term) || (item.module || '').includes(term))
                .slice(0, 12);

            results.innerHTML = found.length === 0
                ? '<li><span class="z-menu-item"><i class="pi pi-inbox"></i>لا توجد نتائج</span></li>'
                : found.map((item) =>
                    `<li><a class="z-menu-item" href="${item.href}"><i class="pi ${item.icon}"></i>${item.label}<span class="z-menu-end">${item.module}</span></a></li>`
                ).join('');
        };

        input.addEventListener('input', () => render(input.value.trim()));
        render('');
    });
</script>
@stack('scripts')
</body>
</html>
