@props(['title', 'desc' => null])

<section class="z-page-head">
    <div>
        <h1>{{ $title }}</h1>
        @if ($desc)<p class="z-page-desc">{{ $desc }}</p>@endif
    </div>
    @isset($actions)
        <div class="z-page-actions" style="margin-top:.25rem">
            {{ $actions }}
        </div>
    @endisset
</section>
