<?php

namespace App\Notifications;

use App\Models\ChatMessage;
use Illuminate\Support\Str;

class ChatMessageNotification extends ParentNotification
{
    public function __construct(public ChatMessage $message) {}

    public function kind(): string
    {
        return 'chat_message';
    }

    public function payload(): array
    {
        return [
            'guardian_id' => $this->message->guardian_id,
            'sender' => $this->message->from_guardian ? $this->message->guardian->name : null,
            'excerpt' => Str::limit($this->message->body, 60),
            'route' => $this->message->from_guardian
                ? route('admin.chat.show', $this->message->guardian_id)
                : route('parent.chat.index'),
        ];
    }
}
