<?php

namespace App\Notifications;

use App\Tenancy\TenantContext;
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
        // The nursery the event happened in: a parent may hold children in more than one.
        return array_merge([
            'kind' => $this->kind(),
            'nursery_id' => app(TenantContext::class)->tenantId(),
            'when' => now()->toIso8601String(),
        ], $this->payload());
    }
}
