<?php

namespace App\Notifications;

use App\Models\ChildPhoto;

class NewPhotoUploadedNotification extends ParentNotification
{
    public function __construct(public ChildPhoto $photo) {}

    public function kind(): string
    {
        return 'photo';
    }

    public function payload(): array
    {
        return [
            'child' => $this->photo->child->name,
            'activity' => $this->photo->activity,
            'date' => $this->photo->photo_date->toDateString(),
            'route' => route('parent.photos.index', $this->photo->child),
        ];
    }
}
