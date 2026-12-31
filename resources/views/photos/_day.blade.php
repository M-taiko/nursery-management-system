<section class="app-day">
    <header class="app-day-head">
        <h2>{{ $dayPhotos->first()->photo_date->isToday() ? __('photos.today') : $dayPhotos->first()->photo_date->translatedFormat('l d F Y') }}</h2>
        <span class="z-badge">{{ __('photos.count', ['count' => $dayPhotos->count()]) }}</span>
    </header>
    <div class="app-gallery" data-gallery>
        @foreach ($dayPhotos as $photo)
            @php($caption = collect([$photo->child?->name, $photo->activity, $photo->description])->filter()->implode(' · '))
            <article class="app-shot">
                @if ($photo->is_video)
                    <video src="{{ $photo->photo_url }}" controls preload="metadata" playsinline aria-label="{{ $caption }}"></video>
                @else
                    <a href="{{ $photo->photo_url }}" data-photo data-caption="{{ $caption }}"><img src="{{ $photo->photo_url }}" alt="{{ $caption }}" loading="lazy"></a>
                @endif
                @if ($deletable ?? false)
                    @can('delete', $photo)
                        <div class="app-shot-delete"><x-z.delete :action="route($area . '.photos.destroy', $photo)" :name="__('photos.photo_of', ['name' => $photo->child?->name])" /></div>
                    @endcan
                @endif
                <div class="app-shot-text">
                    <b>{{ $photo->child?->name }}</b>
                    @if ($photo->activity)<span class="app-shot-activity">{{ $photo->activity }}</span>@endif
                    @if ($photo->description)<small class="app-muted">{{ $photo->description }}</small>@endif
                </div>
            </article>
        @endforeach
    </div>
</section>
