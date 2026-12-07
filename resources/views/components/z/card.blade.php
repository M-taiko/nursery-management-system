@props(['title' => null, 'hint' => null, 'fluid' => false])

<article {{ $attributes->class(['z-card']) }}>
    @if ($title !== null || $hint !== null || isset($actions))
        <div class="z-card-head">
            <div>
                @if ($title)<h3>{{ $title }}</h3>@endif
                @if ($hint)<p class="z-card-hint">{{ $hint }}</p>@endif
            </div>
            @isset($actions)
                <div class="z-card-actions">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</article>
