<span class="app-like is-static"><i class="pi pi-thumbs-up-fill"></i><span class="app-like-count z-num">{{ $post->likers_count }}</span><span>{{ __('posts.likes') }}</span></span>
@if ($post->author)<small class="app-muted">{{ $post->author->name }}</small>@endif
<div class="app-post-actions">
    <a class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" href="{{ route('admin.posts.edit', $post) }}" data-zad-tooltip="{{ __('posts.edit') }}"><i class="pi pi-pencil"></i></a>
    <x-z.delete :action="route('admin.posts.destroy', $post)" :name="$post->title" class="z-btn-text" />
</div>
