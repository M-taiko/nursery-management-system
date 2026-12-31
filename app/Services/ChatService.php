<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\User;
use App\Notifications\ChatMessageNotification;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

class ChatService
{
    private const PAGE = 50;

    public function __construct(private TenantContext $context) {}

    public function messages(User $guardian, ?int $after = null, ?int $before = null): Collection
    {
        $query = ChatMessage::where('guardian_id', $guardian->id)->with('sender');

        if ($after !== null) {
            return $query->where('id', '>', $after)->orderBy('id')->get();
        }

        return $query->when($before, fn ($q) => $q->where('id', '<', $before))
            ->orderByDesc('id')->take(self::PAGE)->get()->reverse()->values();
    }

    public function hasOlderThan(User $guardian, ?ChatMessage $oldest): bool
    {
        return $oldest !== null && ChatMessage::where('guardian_id', $guardian->id)->where('id', '<', $oldest->id)->exists();
    }

    public function dayOf(User $guardian, int $messageId): ?string
    {
        return ChatMessage::where('guardian_id', $guardian->id)->find($messageId)?->created_at->toDateString();
    }

    public function send(User $guardian, User $sender, string $body, bool $fromGuardian): ChatMessage
    {
        $message = ChatMessage::create([
            'guardian_id' => $guardian->id,
            'sender_id' => $sender->id,
            'from_guardian' => $fromGuardian,
            'body' => $body,
        ]);

        $recipients = $fromGuardian
            ? User::permission('message guardians')->active()->get()
            : collect([$guardian]);

        $recipients
            ->reject(fn (User $user) => $this->notices($user, $guardian)->whereNull('read_at')->exists())
            ->each(fn (User $user) => $user->notify(new ChatMessageNotification($message)));

        return $message;
    }

    public function markRead(User $guardian, User $reader, bool $asGuardian): void
    {
        ChatMessage::where('guardian_id', $guardian->id)->unreadBy($asGuardian)->update(['read_at' => now()]);

        $this->notices($reader, $guardian)->whereNull('read_at')->update(['read_at' => now()]);
    }

    private function notices(User $user, User $guardian): MorphMany
    {
        return $user->notifications()
            ->where('type', ChatMessageNotification::class)
            ->where('data->guardian_id', $guardian->id)
            ->where('data->nursery_id', $this->context->tenantId());
    }
}
