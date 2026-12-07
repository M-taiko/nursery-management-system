@extends('layouts.app')

@section('title', 'صور أبنائي')

@section('content')
    <x-z.page-head title="صور أبنائي" desc="لحظاتهم اليومية داخل الروضة">
        <x-slot:actions>
            <form method="GET" class="z-toolbar" style="margin:0">
                <select class="z-input z-input-sm" name="child" aria-label="الطفل">
                    <option value="">{{ __('كل الأبناء') }}</option>
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                    @endforeach
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($photos->isEmpty())
                <x-z.empty icon="pi-image" title="لا صور بعد" hint="يرفع المعلمون صوراً من داخل الروضة" />
            @else
                <div class="app-photo-grid">
                    @foreach ($photos as $photo)
                        <div class="app-photo-item">
                            <img src="{{ $photo->photo_url }}" alt="{{ $photo->child?->name }}" loading="lazy">
                            <small>{{ $photo->child?->name }} · {{ $photo->photo_date->format('Y-m-d') }}</small>
                        </div>
                    @endforeach
                </div>
                {{ $photos->links() }}
            @endif
        </div>
    </section>
@endsection
