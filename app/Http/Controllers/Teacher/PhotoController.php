<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChildPhotoRequest;
use App\Models\Child;
use App\Models\ChildPhoto;
use App\Models\Classroom;
use App\Notifications\NewPhotoUploadedNotification;
use App\Services\PhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PhotoController extends Controller
{
    protected const AREA = 'teacher';

    public function __construct(private PhotoService $photoService) {}

    public function index(Request $request)
    {
        $classrooms = $this->classrooms($request);

        $photos = $this->photoService->getPhotos(array_merge($request->only(['classroom_id', 'date', 'search']), [
            'classroom_ids' => $classrooms->pluck('id')->all(),
        ]));

        return view('photos.index', ['photos' => $photos, 'classrooms' => $classrooms, 'area' => static::AREA]);
    }

    public function create(Request $request)
    {
        $classrooms = $this->classrooms($request);

        $children = Child::active()
            ->whereIn('classroom_id', $classrooms->pluck('id'))
            ->where('classroom_id', $request->input('classroom_id') ?? $classrooms->first()?->id)
            ->where('photo_consent', true)
            ->orderBy('name')
            ->get();

        return view('photos.create', ['classrooms' => $classrooms, 'children' => $children, 'area' => static::AREA]);
    }

    public function store(StoreChildPhotoRequest $request)
    {
        $child = Child::whereIn('classroom_id', $this->classrooms($request)->pluck('id'))->findOrFail($request->child_id);

        if (!$child->photo_consent) {
            return redirect()->back()
                ->with('error', __('photos.no_consent'));
        }

        $photos = $this->photoService->uploadPhotos($request->validated(), $request->user()->id);

        $child->parent?->notify(new NewPhotoUploadedNotification($photos[0]));

        return redirect()->route(static::AREA . '.photos.index')
            ->with('success', __('photos.uploaded'));
    }

    public function destroy(ChildPhoto $photo)
    {
        $this->authorize('delete', $photo);
        $this->photoService->deletePhoto($photo);

        return redirect()->route(static::AREA . '.photos.index')
            ->with('success', __('photos.deleted'));
    }

    protected function classrooms(Request $request): Collection
    {
        return $request->user()->teacherClassrooms()->distinct()->get();
    }
}
