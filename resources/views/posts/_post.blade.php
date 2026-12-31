@php
    $photos = $post->media->reject->is_video;
    $videos = $post->media->filter->is_video;
@endphp
<article class="app-post" id="post-{{ $post->id }}">
    <header class="app-post-head">
        <span class="app-face app-face-logo"><x-nursery-logo :nursery="tenant()" :size="44" alt="" /></span>
        <div>
            <b>{{ tenant()?->name }}</b>
            <time class="app-muted" datetime="{{ $post->created_at->toIso8601String() }}" title="{{ $post->created_at->translatedFormat('l d F Y H:i') }}">{{ $post->created_at->diffForHumans() }}</time>
        </div>
        <span class="app-post-type tone-{{ \App\Models\NurseryPost::TONES[$post->type] ?? 'blue' }}"><i class="pi {{ \App\Models\NurseryPost::TYPES[$post->type] ?? 'pi-megaphone' }}"></i>{{ label($post->type) }}</span>
    </header>

    <div class="app-post-text">
        <h2 dir="auto">{{ $post->title }}</h2>
        @if ($post->body)<p dir="auto">{{ $post->body }}</p>@endif
    </div>

    @if ($photos->isNotEmpty())
        <div class="app-mosaic is-{{ min($photos->count(), 4) }}" data-gallery>
            @foreach ($photos->values() as $index => $photo)
                <a href="{{ $photo->photo_url }}" data-photo data-caption="{{ $post->title }}" @if ($index === 3 && $photos->count() > 4) data-more="+{{ $photos->count() - 4 }}" @endif @if ($index > 3) hidden @endif>
                    <img src="{{ $photo->photo_url }}" alt="{{ $post->title }}" loading="lazy">
                </a>
            @endforeach
        </div>
    @endif
    @foreach ($videos as $video)
        <video class="app-post-video" src="{{ $video->photo_url }}" controls preload="metadata" playsinline aria-label="{{ $post->title }}"></video>
    @endforeach

    <footer class="app-post-foot">@include($foot)</footer>
</article>
