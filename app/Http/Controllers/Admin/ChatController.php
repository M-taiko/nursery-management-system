<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ShowsConversation;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChatMessageRequest;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    use ShowsConversation;

    public function index(Request $request)
    {
        return view('admin.chat.index', $this->conversations($request));
    }

    public function show(Request $request, User $guardian)
    {
        $page = $this->conversation($request, $this->guardian($guardian), false, 'admin.chat.show');

        return $page instanceof View ? $page->with($this->conversations($request)) : $page;
    }

    private function conversations(Request $request): array
    {
        $guardians = User::role('Parent')
            ->when($request->input('search'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhereHas('children', fn ($child) => $child->where('name', 'like', "%{$term}%"))))
            ->addSelect(['last_message_id' => ChatMessage::select('id')->whereColumn('guardian_id', 'users.id')->latest('id')->limit(1)])
            ->withCount(['chatMessages as unread_count' => fn ($q) => $q->unreadBy(guardian: false)])
            ->with('children')
            ->orderByDesc('last_message_id')
            ->orderBy('name')
            ->latest('id')
            ->paginate(20)
            ->withPath(route('admin.chat.index'))
            ->withQueryString();

        return [
            'guardians' => $guardians,
            'lastMessages' => ChatMessage::whereKey($guardians->pluck('last_message_id')->filter())->get()->keyBy('id'),
        ];
    }

    public function store(StoreChatMessageRequest $request, User $guardian)
    {
        return $this->sendMessage($request, $this->guardian($guardian), false, route('admin.chat.show', $guardian));
    }

    private function guardian(User $user): User
    {
        abort_unless($user->hasRole('Parent'), 404);

        return $user;
    }
}
