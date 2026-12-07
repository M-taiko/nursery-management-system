<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * In-app notification base: every child class delivers a structured payload
 * over the database channel; the views translate it with the current locale.
 */
abstract class ParentNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** Message key in the notifications lang file. */
    abstract public function kind(): string;

    /** Values the message placeholders are filled with. */
    abstract public function payload(): array;

    public function toArray(object $notifiable): array
    {
        return array_merge([
            'kind' => $this->kind(),
            'when' => now()->toIso8601String(),
        ], $this->payload());
    }
}
