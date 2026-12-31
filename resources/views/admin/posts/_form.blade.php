<x-z.card>
    <form method="POST" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" enctype="multipart/form-data" class="app-stack">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        <fieldset class="app-choices">
            <legend class="app-field-label">{{ __('posts.type') }}<span class="app-req">*</span></legend>
            @foreach (\App\Models\NurseryPost::TYPES as $type => $icon)
                <label class="app-choice tone-{{ \App\Models\NurseryPost::TONES[$type] }}">
                    <input type="radio" name="type" value="{{ $type }}" required @checked(old('type', $post->type ?? 'news') === $type)>
                    <i class="pi {{ $icon }}"></i>
                    <span>{{ label($type) }}</span>
                </label>
            @endforeach
        </fieldset>
        @error('type')<p class="z-field-error" role="alert">{{ $message }}</p>@enderror

        <x-z.field :label="__('posts.heading')" name="title" :value="$post->title" maxlength="255" :placeholder="__('posts.heading_placeholder')" required />
        <x-z.textarea :label="__('posts.body')" name="body" :value="$post->body" rows="6" :placeholder="__('posts.body_placeholder')" />

        @if ($post->media->isNotEmpty())
            <fieldset class="app-choices">
                <legend class="app-field-label">{{ __('posts.current_media') }}</legend>
                <small class="app-muted app-choices-hint">{{ __('posts.remove_hint') }}</small>
                @foreach ($post->media as $media)
                    <label class="app-removable">
                        <input type="checkbox" name="remove_media[]" value="{{ $media->id }}" aria-label="{{ __('posts.remove') }}" @checked(in_array($media->id, old('remove_media', [])))>
                        @if ($media->is_video)
                            <video src="{{ $media->photo_url }}" preload="metadata" muted></video>
                        @else
                            <img src="{{ $media->photo_url }}" alt="">
                        @endif
                        <span><i class="pi pi-trash"></i>{{ __('posts.remove') }}</span>
                    </label>
                @endforeach
            </fieldset>
        @endif

        <x-photo-drop :label="$post->exists ? __('posts.add_media') : __('posts.media')" />

        @unless ($post->exists)
            <x-z.switch :label="__('posts.notify')" name="notify" :checked="! $errors->any()" />
        @endunless

        <div class="app-form-actions">
            <button type="submit" class="z-btn"><i class="pi {{ $post->exists ? 'pi-check' : 'pi-send' }}"></i><span>{{ $post->exists ? __('posts.save') : __('posts.publish') }}</span></button>
            <a class="z-btn z-btn-outlined" href="{{ route('admin.posts.index') }}"><span>{{ __('posts.cancel') }}</span></a>
        </div>
    </form>
</x-z.card>
