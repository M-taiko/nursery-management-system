<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use App\Support\Nav;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Keeps or drops a sidebar page in Quick access (the star beside each page). */
class NavStarController extends Controller
{
    public function __invoke(Request $request, Nav $nav): JsonResponse
    {
        $validated = $request->validate([
            'href' => ['required', 'string', Rule::in(array_column($nav->pages($request->user()), 'href'))],
            'on' => ['required', 'boolean'],
        ]);

        $nav->setStarred($request->user(), $validated['href'], (bool) $validated['on']);

        return response()->json(['starred' => $nav->starred($request->user())]);
    }
}
