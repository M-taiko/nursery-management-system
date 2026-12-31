<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Concerns\ShowsConversation;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChatMessageRequest;
use Illuminate\Http\Request;

class ParentChatController extends Controller
{
    use ShowsConversation;

    public function index(Request $request)
    {
        return $this->conversation($request, $request->user(), true, 'parent.chat.index');
    }

    public function store(StoreChatMessageRequest $request)
    {
        return $this->sendMessage($request, $request->user(), true, route('parent.chat.index'));
    }
}
