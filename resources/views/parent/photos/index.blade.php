@extends('layouts.app')

@section('title', 'صور أبنائي')

@section('content')
    <x-z.page-head title="صور أبنائي" desc="لحظاتهم اليومية داخل الروضة">
        <x-slot:actions>
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الطفل</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="child" aria-label="الطفل">
                                <option value="">{{ __('كل الأبناء') }}</option>
                                @foreach ($children as $child)
                                    <option value="{{ $child->id }}" @selected((string) $child->id === request('child'))>{{ $child->name }}</option>
                                @endforeach
                            </select>
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>عرض</span></button>
                </div>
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
                            <x-z.media :photo="$photo" />
                            <small>{{ $photo->child?->name }} · {{ $photo->photo_date->format('Y-m-d') }}</small>
                        </div>
                    @endforeach
                </div>
                {{ $photos->links() }}
            @endif
        </div>
    </section>
@endsection
