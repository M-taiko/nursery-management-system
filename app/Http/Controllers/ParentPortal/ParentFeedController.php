<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\NurseryPost;
use Illuminate\Http\Request;

class ParentFeedController extends Controller
{
    public function index(Request $request)
    {
        $posts = NurseryPost::with('media')
            ->withCount('likers')
            ->withExists(['likers as is_liked' => fn ($q) => $q->whereKey($request->user()->id)])
            ->when($request->input('type'), fn ($q, $type) => $q->where('type', $type))
            ->latest()->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('parent.feed.index', ['posts' => $posts]);
    }

    public function like(Request $request, NurseryPost $post)
    {
        $liked = $post->likers()->toggle($request->user()->id)['attached'] !== [];

        return $request->expectsJson()
            ? response()->json(['liked' => $liked, 'count' => $post->likers()->count()])
            : redirect()->to(url()->previous(route('parent.feed.index')) . '#post-' . $post->id);
    }
}
