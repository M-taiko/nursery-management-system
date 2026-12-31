<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class NurseryPostMedia extends Model
{
    protected $table = 'nursery_post_media';

    protected $fillable = ['photo_path', 'thumbnail_path', 'file_size', 'mime_type'];

    public function getPhotoUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->photo_path);
    }

    public function getIsVideoAttribute(): bool
    {
        return str_starts_with((string) $this->mime_type, 'video/');
    }
}
