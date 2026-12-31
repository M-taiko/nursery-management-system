<?php

namespace App\Notifications;

use App\Models\NurseryPost;

class NurseryPostNotification extends ParentNotification
{
    public function __construct(public NurseryPost $post) {}

    public function kind(): string
    {
        return 'nursery_post';
    }

    public function payload(): array
    {
        return [
            'type' => $this->post->type,
            'title' => $this->post->title,
            'route' => route('parent.feed.index') . '#post-' . $this->post->id,
        ];
    }
}
