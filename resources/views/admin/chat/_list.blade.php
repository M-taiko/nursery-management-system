<aside class="app-inbox" aria-label="{{ __('chat.title') }}">
    <form method="GET" action="{{ route('admin.chat.index') }}" class="app-inbox-search" role="search">
        <div class="z-field">
            <i class="pi pi-search"></i>
            <input class="z-input z-input-fluid" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('chat.search') }}" aria-label="{{ __('chat.search') }}">
        </div>
    </form>

    <div class="app-inbox-list">
        @forelse ($guardians as $contact)
            @php($last = $lastMessages[$contact->last_message_id] ?? null)
            <a @class(['app-inbox-item', 'is-current' => $contact->is($guardian ?? null), 'is-unread' => $contact->unread_count > 0]) href="{{ route('admin.chat.show', $contact) }}" @if ($contact->is($guardian ?? null)) aria-current="page" @endif>
                <x-person-avatar :name="$contact->name" />
                <span class="app-inbox-text">
                    <b>{{ $contact->name }}</b>
                    <small>@if ($last){{ $last->from_guardian ? '' : __('chat.you') . ' ' }}{{ \Illuminate\Support\Str::limit($last->body, 60) }}@else{{ $contact->children->pluck('name')->implode(' · ') ?: __('chat.no_messages') }}@endif</small>
                </span>
                <span class="app-inbox-side">
                    @if ($last)<time class="z-num" dir="ltr">{{ $last->created_at->isToday() ? $last->created_at->format('H:i') : $last->created_at->format('d/m') }}</time>@endif
                    @if ($contact->unread_count)<span class="z-badge z-badge-danger z-badge-sm" aria-label="{{ __('chat.unread', ['count' => $contact->unread_count]) }}">{{ $contact->unread_count }}</span>@endif
                </span>
            </a>
        @empty
            <div class="app-chat-empty"><span class="app-round-icon"><i class="pi pi-search"></i></span><b>{{ __('chat.no_results') }}</b></div>
        @endforelse
    </div>

    @if ($guardians->hasPages())
        <nav class="app-inbox-pages">
            @if ($guardians->previousPageUrl())<a class="z-btn z-btn-sm z-btn-text" href="{{ $guardians->previousPageUrl() }}"><i class="pi pi-chevron-right"></i><span>{{ __('chat.previous_page') }}</span></a>@endif
            <small class="app-muted z-num" dir="ltr">{{ $guardians->currentPage() }} / {{ $guardians->lastPage() }}</small>
            @if ($guardians->nextPageUrl())<a class="z-btn z-btn-sm z-btn-text" href="{{ $guardians->nextPageUrl() }}"><span>{{ __('chat.next_page') }}</span><i class="pi pi-chevron-left"></i></a>@endif
        </nav>
    @endif
</aside>
