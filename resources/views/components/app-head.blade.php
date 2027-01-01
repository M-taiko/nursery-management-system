{{-- What makes the site an installable app, for every page a person can land on. --}}
<link rel="manifest" href="/manifest.json">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/nursery-mark.svg') }}">
<link rel="apple-touch-icon" href="{{ asset('images/brand/app-apple-180.png') }}">
