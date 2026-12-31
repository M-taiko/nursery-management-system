@php
    $day = $previousDay ?? null;
@endphp
@foreach ($messages as $message)
    @php
        $isMine = $message->from_guardian === $asGuardian;
        $messageDay = $message->created_at->toDateString();
        $startsDay = $messageDay !== $day;
        $day = $messageDay;
    @endphp
    <div @class(['app-chat-row', 'is-mine' => $isMine]) data-message-id="{{ $message->id }}">
        @if ($startsDay)
            <span class="app-chat-day">{{ $message->created_at->isToday() ? __('chat.today') : ($message->created_at->isYesterday() ? __('chat.yesterday') : $message->created_at->translatedFormat('l d F Y')) }}</span>
        @endif
        <div class="app-chat-bubble">
            @if ($isMine && ! $asGuardian && $message->sender)
                <small class="app-chat-author">{{ $message->sender->name }}</small>
            @endif
            <p dir="auto">{{ $message->body }}</p>
            <time class="z-num" dir="ltr" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('H:i') }}</time>
        </div>
    </div>
@endforeach
