@extends('layouts.print')

@section('title', __('children.card_of', ['name' => $child->name]))

@section('content')
    <div class="app-qr-page-head">
        <div>
            <h1>{{ __('children.card_title') }}</h1>
            <p>{{ __('children.card_hint') }}</p>
        </div>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.children.show', $child) }}"><i class="pi pi-arrow-right"></i><span>{{ __('children.back_to_file') }}</span></a>
    </div>

    <div class="app-qr-card">
        <div class="app-qr-brand">
            <x-nursery-logo :nursery="tenant()" :size="36" alt="" />
            <b>{{ tenant()?->name }}</b>
            @if ($child->branch)<span>{{ $child->branch->name }}</span>@endif
        </div>
        <div class="app-qr-person">
            @if ($child->photo)
                <img class="app-qr-photo" src="{{ $child->photo_url }}" alt="{{ $child->name }}" width="128" height="128">
            @else
                <span class="app-qr-photo app-qr-initials">{{ $child->initials }}</span>
            @endif
            <div class="app-qr-details">
                <h2>{{ $child->name }}</h2>
                <p>{{ $child->stage?->name }} — {{ $child->classroom?->name }}</p>
                <p>{{ __('children.guardian_name', ['name' => $child->parent?->name]) }}</p>
                @if ($child->parent?->phone)<p><span class="z-num" dir="ltr">{{ $child->parent->phone }}</span></p>@endif
            </div>
        </div>

        @if ($child->pickup_code)
            <div class="app-qr-side">
                <div class="app-qr-code">
                    {!! \App\Support\ChildQrCode::svg($child->pickup_code, 200) !!}
                    @if ($child->photo)
                        <img src="{{ $child->photo_url }}" alt="" width="44" height="44">
                    @endif
                </div>
                <strong class="z-num" dir="ltr">{{ $child->pickup_code }}</strong>
            </div>
        @endif
    </div>
@endsection

@push('styles')
    <style>
        .app-qr-page-head { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between; margin-bottom: 1rem; }
        .app-qr-page-head h1 { margin: 0; font-size: 1.25rem; }
        .app-qr-page-head p { margin: .25rem 0 0; color: #475569; }
        .app-qr-card { display: flex; flex-wrap: wrap; gap: 1.25rem 1.5rem; align-items: center; justify-content: space-between; max-width: 38rem; margin: 0 auto; padding: 1.25rem; border: 1px dashed #94a3b8; border-radius: 1rem; background: #fff; color: #0f172a; break-inside: avoid; }
        .app-qr-brand { display: flex; flex-basis: 100%; align-items: center; gap: .625rem; padding-bottom: .875rem; border-bottom: 1px solid #e2e8f0; }
        .app-qr-brand span { margin-inline-start: auto; color: #475569; font-size: .875rem; }
        .app-qr-person { display: flex; flex: 1; gap: 1rem; align-items: center; min-width: 0; }
        .app-qr-photo { flex: none; width: 8rem; height: 8rem; border: 1px solid #cbd5e1; border-radius: .75rem; object-fit: cover; }
        .app-qr-initials { display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: 700; }
        .app-qr-details { min-width: 0; overflow-wrap: anywhere; }
        .app-qr-details h2 { margin: 0 0 .25rem; font-size: 1.125rem; }
        .app-qr-details p { margin: .125rem 0; color: #475569; font-size: .875rem; }
        .app-qr-side { flex: none; text-align: center; }
        .app-qr-code { position: relative; width: 200px; height: 200px; }
        .app-qr-code svg { display: block; }
        .app-qr-code img { position: absolute; inset: 0; box-sizing: content-box; width: 44px; height: 44px; margin: auto; border: 3px solid #fff; border-radius: .5rem; object-fit: cover; }
        @media screen and (max-width: 40rem) { .app-qr-card { flex-direction: column; } }
        @media print { .app-qr-page-head { display: none; } }
    </style>
@endpush
