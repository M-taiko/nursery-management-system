@extends('layouts.print')

@section('title', 'بطاقة ' . $child->name)

@section('content')
    <div class="z-page" style="padding:0">
        <div class="z-page-head app-no-print">
            <div>
                <h1>بطاقة استلام الطفل</h1>
                <p class="z-page-desc">امسح الرمز أو اكتب الرمز في بوابة QR لتسجيل الحضور والانصراف</p>
            </div>
            <div class="z-page-actions">
                <a class="z-btn z-btn-outlined" href="{{ route('admin.children.show', $child) }}"><i class="pi pi-arrow-right"></i><span>رجوع للملف</span></a>
            </div>
        </div>

        <div class="app-print-card">
            <div style="display:flex;gap:1.25rem;align-items:center;text-align:start">
                <img src="{{ $child->photo_url }}" alt="{{ $child->name }}" width="72" height="72" style="width:4.5rem;height:4.5rem;border-radius:var(--z-radius-lg);object-fit:cover">

                <div style="flex:1">
                    <h2 style="margin:0 0 .25rem">{{ $child->name }}</h2>
                    <p class="app-muted" style="margin:0">{{ $child->stage->name }} — {{ $child->classroom->name }}</p>
                    <p class="app-muted z-num" style="margin:.25rem 0 0">{{ $child->pickup_code }}</p>
                </div>

                <div style="background:#fff;padding:.5rem;border-radius:var(--z-radius-md)">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(140)->generate($child->pickup_code) !!}
                </div>
            </div>

            <p class="app-muted" style="margin-top:1rem">
                {{ tenant()?->name }} · {{ $child->branch?->name ?? '' }} · ولي الأمر: {{ $child->parent->name }} · <span class="z-num" class="z-ltr-text" dir="ltr">{{ $child->parent->phone }}</span>
            </p>
        </div>
    </div>
@endsection
