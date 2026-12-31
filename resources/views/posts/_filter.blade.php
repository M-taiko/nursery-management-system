<nav class="app-filter" aria-label="{{ __('posts.filter') }}">
    <a @class(['app-filter-item', 'is-current' => ! request('type')]) href="{{ url()->current() }}"><i class="pi pi-list"></i><span>{{ __('posts.all') }}</span></a>
    @foreach (\App\Models\NurseryPost::TYPES as $type => $icon)
        <a @class(['app-filter-item', 'is-current' => request('type') === $type]) href="{{ url()->current() }}?type={{ $type }}"><i class="pi {{ $icon }}"></i><span>{{ label($type) }}</span></a>
    @endforeach
</nav>
