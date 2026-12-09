<?php

namespace App\Services;

use App\Models\ChildPhoto;
use Illuminate\Support\Facades\Storage;

class PhotoService
{
    public function __construct(private CompressedImage $images) {}

    public function uploadPhotos(array $data, $uploaderId): array
    {
        $photos = [];

        foreach ($data['photos'] as $uploadedFile) {
            // Videos are stored as sent: this host has no video encoder to shrink them.
            $isVideo = str_starts_with($uploadedFile->getMimeType(), 'video/');
            $photoPath = $isVideo
                ? $uploadedFile->store('children/videos', 'public')
                : $this->images->store($uploadedFile, 'children/photos');
            $thumbnailPath = $isVideo ? null : $this->images->thumbnail($photoPath, 300, 'children/thumbnails');

            $photos[] = ChildPhoto::create([
                'child_id' => $data['child_id'],
                'uploaded_by' => $uploaderId,
                'photo_path' => $photoPath,
                'thumbnail_path' => $thumbnailPath,
                'activity' => $data['activity'] ?? null,
                'description' => $data['description'] ?? null,
                'photo_date' => $data['photo_date'],
                'file_size' => Storage::disk('public')->size($photoPath),
                'mime_type' => $isVideo ? $uploadedFile->getMimeType() : (Storage::disk('public')->mimeType($photoPath)),
            ]);
        }

        return $photos;
    }

    public function getPhotos(array $filters = [])
    {
        $query = ChildPhoto::with(['child', 'uploader']);

        if (!empty($filters['child_id'])) {
            $query->where('child_id', $filters['child_id']);
        }

        // An empty list means "no classrooms" and must match nothing.
        if (isset($filters['classroom_ids'])) {
            $query->whereHas('child', fn ($q) => $q->whereIn('classroom_id', $filters['classroom_ids']));
        }

        if (!empty($filters['classroom_id'])) {
            $query->whereHas('child', fn ($q) => $q->where('classroom_id', $filters['classroom_id']));
        }

        if (!empty($filters['date'])) {
            $query->whereDate('photo_date', $filters['date']);
        }

        if (!empty($filters['activity'])) {
            $query->where('activity', 'like', '%' . $filters['activity'] . '%');
        }

        return $query->latest('photo_date')->paginate(20);
    }

    public function deletePhoto(ChildPhoto $photo): bool
    {
        Storage::disk('public')->delete($photo->photo_path);
        if ($photo->thumbnail_path) {
            Storage::disk('public')->delete($photo->thumbnail_path);
        }

        return $photo->delete();
    }
}
