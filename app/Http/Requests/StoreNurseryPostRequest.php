<?php

namespace App\Http\Requests;

use App\Models\NurseryPost;
use App\Rules\PictureOrVideo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNurseryPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage nursery posts');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(NurseryPost::TYPES))],
            'title' => 'required|string|max:255',
            'body' => 'nullable|string|max:5000',
            'photos' => 'nullable|array|max:20',
            'photos.*' => ['file', new PictureOrVideo()],
            'remove_media' => 'nullable|array',
            'remove_media.*' => 'integer',
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => __('posts.type_required'),
            'title.required' => __('posts.title_required'),
            'photos.max' => __('posts.photos_max'),
            'photos.*.uploaded' => __('posts.upload_failed'),
        ];
    }
}
