<section class="app-chat" data-chat data-chat-url="{{ $url }}" data-chat-error="{{ __('chat.send_failed') }}">
    <header class="app-chat-head">@include($head)</header>

    <div class="app-chat-log" data-chat-log role="log" aria-label="{{ __('chat.conversation') }}" tabindex="0">
        @if ($hasOlder)
            <a class="z-btn z-btn-sm z-btn-outlined app-chat-older" href="{{ $url }}?before={{ $messages->first()->id }}"><i class="pi pi-chevron-up"></i><span>{{ __('chat.older') }}</span></a>
        @endif
        @if ($messages->isEmpty())
            <div class="app-chat-empty" data-chat-empty>
                <span class="app-round-icon"><i class="pi pi-comments"></i></span>
                <b>{{ __('chat.no_messages') }}</b>
                <small class="app-muted">{{ __('chat.start') }}</small>
            </div>
        @endif
        @include('chat._messages')
    </div>

    @if ($isArchive)
        <a class="z-btn z-btn-outlined app-chat-latest" href="{{ $url }}"><i class="pi pi-chevron-down"></i><span>{{ __('chat.latest') }}</span></a>
    @else
        <form method="POST" action="{{ $url }}" class="app-chat-form" data-chat-form>
            @csrf
            <textarea class="z-input" name="body" rows="1" maxlength="2000" required placeholder="{{ __('chat.placeholder') }}" aria-label="{{ __('chat.message') }}">{{ old('body') }}</textarea>
            <button class="z-btn z-btn-rounded z-btn-icon-only" type="submit" aria-label="{{ __('chat.send') }}"><i class="pi pi-send"></i></button>
        </form>
        @error('body')<p class="z-field-error" role="alert">{{ $message }}</p>@enderror
    @endif
</section>
