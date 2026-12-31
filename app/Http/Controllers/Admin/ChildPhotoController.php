<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Teacher\PhotoController;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ChildPhotoController extends PhotoController
{
    protected const AREA = 'admin';

    protected function classrooms(Request $request): Collection
    {
        return Classroom::orderBy('name')->get();
    }
}
