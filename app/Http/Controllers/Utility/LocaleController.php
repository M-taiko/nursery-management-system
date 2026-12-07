<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate(['locale' => 'required|in:ar,en']);

        $request->session()->put('locale', $validated['locale']);

        if ($request->user()?->tenant) {
            $request->user()->tenant->update(['locale' => $validated['locale']]);
        }

        return back();
    }
}
