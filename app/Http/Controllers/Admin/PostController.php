<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNurseryPostRequest;
use App\Models\NurseryPost;
use App\Models\User;
use App\Notifications\NurseryPostNotification;
use App\Services\PhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class PostController extends Controller
{
    public function __construct(private PhotoService $photos) {}

    public function index(Request $request)
    {
        $posts = NurseryPost::with(['media', 'author'])
            ->withCount('likers')
            ->when($request->input('type'), fn ($q, $type) => $q->where('type', $type))
            ->latest()->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.posts.index', ['posts' => $posts]);
    }

    public function create()
    {
        return view('admin.posts.create', ['post' => new NurseryPost()]);
    }

    public function store(StoreNurseryPostRequest $request)
    {
        $post = NurseryPost::create($request->safe()->only(['type', 'title', 'body']) + ['author_id' => $request->user()->id]);
        $this->attachMedia($post, $request);

        if ($request->boolean('notify')) {
            Notification::send(User::role('Parent')->active()->get(), new NurseryPostNotification($post));
        }

        return redirect()->route('admin.posts.index')->with('success', __('posts.published'));
    }

    public function edit(NurseryPost $post)
    {
        return view('admin.posts.edit', ['post' => $post->load('media')]);
    }

    public function update(StoreNurseryPostRequest $request, NurseryPost $post)
    {
        $post->update($request->safe()->only(['type', 'title', 'body']));

        foreach ($post->media()->whereKey($request->validated('remove_media') ?? [])->get() as $media) {
            $this->photos->deleteFiles($media);
            $media->delete();
        }

        $this->attachMedia($post, $request);

        return redirect()->route('admin.posts.index')->with('success', __('posts.updated'));
    }

    public function destroy(NurseryPost $post)
    {
        foreach ($post->media as $media) {
            $this->photos->deleteFiles($media);
            $media->delete();
        }

        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', __('posts.deleted'));
    }

    private function attachMedia(NurseryPost $post, StoreNurseryPostRequest $request): void
    {
        foreach ($request->file('photos', []) as $file) {
            $post->media()->create($this->photos->storeFile($file, 'posts'));
        }
    }
}
