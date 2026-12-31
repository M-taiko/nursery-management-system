<?php

namespace App\Services;

use App\Models\ChildPhoto;
use App\Models\NurseryPostMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PhotoService
{
    public function __construct(private CompressedImage $images) {}

    public function uploadPhotos(array $data, $uploaderId): array
    {
        $photos = [];

        foreach ($data['photos'] as $uploadedFile) {
            $photos[] = ChildPhoto::create([
                'child_id' => $data['child_id'],
                'uploaded_by' => $uploaderId,
                'activity' => $data['activity'] ?? null,
                'description' => $data['description'] ?? null,
                'photo_date' => $data['photo_date'],
            ] + $this->storeFile($uploadedFile, 'children'));
        }

        return $photos;
    }

    public function storeFile(UploadedFile $file, string $directory): array
    {
        $isVideo = str_starts_with($file->getMimeType(), 'video/');
        $path = $isVideo
            ? $file->store("{$directory}/videos", 'public')
            : $this->images->store($file, "{$directory}/photos");

        return [
            'photo_path' => $path,
            'thumbnail_path' => $isVideo ? null : $this->images->thumbnail($path, 300, "{$directory}/thumbnails"),
            'file_size' => Storage::disk('public')->size($path),
            'mime_type' => $isVideo ? $file->getMimeType() : Storage::disk('public')->mimeType($path),
        ];
    }

    public function deleteFiles(ChildPhoto|NurseryPostMedia $media): void
    {
        Storage::disk('public')->delete(array_filter([$media->photo_path, $media->thumbnail_path]));
    }

    public function getPhotos(array $filters = [])
    {
        $query = ChildPhoto::with(['child', 'uploader']);

        if (!empty($filters['child_id'])) {
            $query->where('child_id', $filters['child_id']);
        }

        if (!empty($filters['search'])) {
            $query->whereHas('child', fn ($q) => $q->search($filters['search']));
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

        return $query->latest('photo_date')->latest('id')->paginate(20)->withQueryString();
    }

    public function deletePhoto(ChildPhoto $photo): bool
    {
        $this->deleteFiles($photo);

        return $photo->delete();
    }
}
