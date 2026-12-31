<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\StoreChatMessageRequest;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\Request;

trait ShowsConversation
{
    public function __construct(private ChatService $chat) {}

    private function conversation(Request $request, User $guardian, bool $asGuardian, string $view)
    {
        $validated = $request->validate(['after' => 'nullable|integer|min:0', 'before' => 'nullable|integer|min:1']);

        $this->chat->markRead($guardian, $request->user(), $asGuardian);

        if ($request->expectsJson()) {
            return $this->newMessages($guardian, (int) ($validated['after'] ?? 0), $asGuardian);
        }

        $before = isset($validated['before']) ? (int) $validated['before'] : null;
        $messages = $this->chat->messages($guardian, before: $before);

        return view($view, [
            'guardian' => $guardian,
            'messages' => $messages,
            'asGuardian' => $asGuardian,
            'isArchive' => $before !== null,
            'hasOlder' => $this->chat->hasOlderThan($guardian, $messages->first()),
        ]);
    }

    private function sendMessage(StoreChatMessageRequest $request, User $guardian, bool $asGuardian, string $backTo)
    {
        $this->chat->send($guardian, $request->user(), $request->validated('body'), $asGuardian);

        return $request->expectsJson()
            ? $this->newMessages($guardian, (int) $request->validated('after'), $asGuardian)
            : redirect()->to($backTo);
    }

    private function newMessages(User $guardian, int $after, bool $asGuardian)
    {
        return response()->json([
            'html' => view('chat._messages', [
                'messages' => $this->chat->messages($guardian, after: $after),
                'previousDay' => $this->chat->dayOf($guardian, $after),
                'asGuardian' => $asGuardian,
            ])->render(),
        ]);
    }
}
