<form method="POST" action="{{ route('parent.feed.like', $post) }}" class="app-inline-form" data-like-form data-like-error="{{ __('posts.like_failed') }}">
    @csrf
    <button type="submit" class="app-like" aria-pressed="{{ $post->is_liked ? 'true' : 'false' }}">
        <i class="pi {{ $post->is_liked ? 'pi-thumbs-up-fill' : 'pi-thumbs-up' }}"></i>
        <span>{{ __('posts.like') }}</span>
        <span class="app-like-count z-num" data-like-count>{{ $post->likers_count }}</span>
    </button>
</form>
