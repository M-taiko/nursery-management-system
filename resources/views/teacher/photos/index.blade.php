@extends('layouts.app')

@section('title', 'صور الأطفال')

@section('content')
    <x-z.page-head title="صور الأطفال" desc="لقطات اليوم التي رفعتُها — تظهر لولي الأمر">
        <x-slot:actions>
            <a class="z-btn" href="{{ route('teacher.photos.create') }}"><i class="pi pi-plus"></i><span>رفع صور</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-toolbar">
                <select class="z-input z-input-sm" name="classroom_id" aria-label="الفصل">
                    <option value="">{{ __('كل فصولي') }}</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected((string) $classroom->id === request('classroom_id'))>{{ $classroom->name }}</option>
                    @endforeach
                </select>
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $photos->total() }}</span>
            </form>

            @if ($photos->isEmpty())
                <x-z.empty icon="pi-image" title="لا صور" hint="ارفع أول صورة" />
            @else
                <div class="app-photo-grid">
                    @foreach ($photos as $photo)
                        <div class="app-photo-item">
                            <img src="{{ $photo->photo_url }}" alt="{{ $photo->child?->name }}" loading="lazy">
                            <small>{{ $photo->child?->name }} · {{ $photo->photo_date->format('Y-m-d') }}</small>
                            @can('delete child photos')
                                <form method="POST" action="{{ route('teacher.photos.destroy', $photo) }}" class="app-inline-form">
                                    @csrf
                                    @method('DELETE')
                                    <button class="z-btn z-btn-sm z-btn-danger" type="submit" data-zad-tooltip="{{ __('حذف') }}"><i class="pi pi-trash"></i></button>
                                </form>
                            @endcan
                        </div>
                    @endforeach
                </div>
                {{ $photos->links() }}
            @endif
        </div>
    </section>
@endsection
